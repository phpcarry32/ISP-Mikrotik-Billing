<?php

namespace App\Http\Controllers\Payment;

use App\Exceptions\DuplicatePaymentException;
use App\Http\Controllers\Controller;
use App\Models\PaymentIntent;
use App\Services\GatewayPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PayBridgePaymentController extends Controller
{
    public function __construct(protected GatewayPaymentService $gateways) {}

    /**
     * Handle Success redirect from Gateway (as expected by PayBridge drivers)
     */
    public function success(Request $request, string $gateway)
    {
        return $this->processVerification($request, $gateway);
    }

    /**
     * Handle Failure redirect from Gateway
     */
    public function fail(Request $request, string $gateway)
    {
        return $this->backToPayment('error', 'Payment was cancelled or failed.');
    }

    /**
     * Handle Cancel redirect from Gateway
     */
    public function cancel(Request $request, string $gateway)
    {
        return $this->backToPayment('error', 'Payment was cancelled.');
    }

    /**
     * Generic callback handler for gateways configured with /payment/{gateway}/callback
     */
    public function callback(Request $request, string $gateway)
    {
        $status = is_string($request->input('status')) ? strtolower($request->input('status')) : '';
        if (in_array($status, ['cancel', 'cancelled', 'canceled'])) {
            return $this->cancel($request, $gateway);
        }

        if (in_array($status, ['fail', 'failed', 'failure', 'error'])) {
            return $this->fail($request, $gateway);
        }

        return $this->processVerification($request, $gateway);
    }

    /**
     * Server-to-server IPN / Webhooks.
     *
     * The payload is never credited as received: several drivers accept any payload that says
     * "success", so the gateway is always asked directly.
     */
    public function webhook(Request $request, string $gateway)
    {
        try {
            $result = $this->gateways->confirm($gateway, $this->verificationData($request));
        } catch (DuplicatePaymentException) {
            return response()->json(['success' => true, 'message' => 'Already processed']);
        } catch (\Throwable $e) {
            Log::error("PayBridge webhook error for {$gateway}: ".$e->getMessage());

            // A 5xx makes the gateway deliver the notification again.
            return response()->json(['error' => 'Server Error'], 500);
        }

        if ($result['status'] !== 'paid') {
            return response()->json(['success' => false, 'message' => 'Payment could not be verified'], 400);
        }

        $this->logPayment($result['intent'], $request, 'webhook');

        return response()->json(['success' => true, 'message' => 'Processed successfully']);
    }

    /**
     * Core verification and billing activation using PayBridge driver verify()
     */
    protected function processVerification(Request $request, string $gateway)
    {
        try {
            $result = $this->gateways->confirm($gateway, $this->verificationData($request));
        } catch (DuplicatePaymentException $e) {
            // Usually the webhook arriving before the customer's browser does.
            return $this->done(PaymentIntent::where('transaction_id', $e->transactionId)->first(), 'info', 'This payment has already been processed.');
        } catch (\Throwable $e) {
            Log::error("PayBridge verification exception for [{$gateway}]: ".$e->getMessage());

            return $this->backToPayment('error', 'We could not process this payment right now. If money was deducted, please contact support.');
        }

        if ($result['status'] !== 'paid') {
            return $this->backToPayment('error', 'Payment verification failed: '.$result['message']);
        }

        $intent = $result['intent'];
        $this->logPayment($intent, $request, 'callback');

        return $this->done($intent, 'success', "Payment of BDT {$intent->amount} received successfully. TrxID: {$result['transaction_id']}");
    }

    private function verificationData(Request $request): array
    {
        $data = $request->all();

        // Stripe and Binance nest the identifiers that verify() needs.
        $binance = is_string($data['data'] ?? null) ? json_decode($data['data'], true) : null;
        $stripeSession = data_get($data, 'data.object.id');

        return $data
            + (is_array($binance) && isset($binance['merchantTradeNo']) ? ['merchantTradeNo' => $binance['merchantTradeNo']] : [])
            + (is_string($stripeSession) ? ['session_id' => $stripeSession] : []);
    }

    private function backToPayment(string $level, string $message)
    {
        $route = session('payment_intent_source') === 'quick_pay' ? 'quick.pay' : 'filament.portal.pages.pay-bill';

        return redirect()->route($route)->with($level, $message);
    }

    private function done(?PaymentIntent $intent, string $level, string $message)
    {
        $source = $intent->source ?? session('payment_intent_source');

        return redirect()->route($source === 'quick_pay' ? 'quick.pay' : 'filament.portal.pages.portal-dashboard')->with($level, $message);
    }

    private function logPayment(PaymentIntent $intent, Request $request, string $via): void
    {
        $customer = $intent->customer;

        activity('payment')
            ->event('payment_success')
            ->performedOn($customer)
            ->withProperties([
                'attributes' => [
                    'customer_unique_id' => $customer->customer_unique_id,
                    'customer_name' => $customer->customer_name,
                    'mobile' => $customer->mobile,
                    'gateway' => $intent->gateway,
                    'amount' => number_format((float) $intent->amount, 2),
                    'transaction_id' => $intent->transaction_id,
                    'ip_address' => $request->ip(),
                ],
            ])
            ->log("Payment of BDT {$intent->amount} received via {$intent->gateway} {$via} for {$customer->customer_name} (ID: {$customer->customer_unique_id}). TrxID: {$intent->transaction_id}");
    }
}
