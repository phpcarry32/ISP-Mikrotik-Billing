<?php

namespace App\Services;

use App\Models\CustomersInfo;
use App\Models\PaymentIntent;
use Illuminate\Support\Facades\Log;
use PayBridge\Payment\Facades\PayBridge;
use PayBridge\Payment\Models\PaymentGatewaySetting;

/**
 * Starts PayBridge payments and decides whether a callback proves one was made.
 */
class GatewayPaymentService
{
    /** Where each gateway reports our own reference in its server-to-server reply. */
    private const REFERENCE_KEYS = [
        'tran_id', 'mer_txnid', 'merchantInvoiceNumber', 'order_id', 'orderId', 'customer_order_id',
        'client_reference_id', 'MerchantTransactionId', 'merchantTransactionId', 'data.merchantTradeNo',
        '0.customer_order_id', '0.order_id', 'purchase_units.0.reference_id', 'transaction_id',
    ];

    private const AMOUNT_KEYS = ['amount', 'totalAmount', 'data.totalAmount', '0.amount', 'price_amount'];

    /**
     * Gateways whose reply does not say which order was paid. Any completed payment could be
     * presented for any order, so these are left for staff to confirm.
     */
    private const UNBOUND = ['rocket'];

    public function __construct(private PaymentService $payments) {}

    public static function activeGateway(string $code): ?PaymentGatewaySetting
    {
        return PaymentGatewaySetting::where('code', $code)->where('is_active', true)->first();
    }

    /**
     * @return array the driver's response, with the recorded intent under "intent"
     */
    public function start(CustomersInfo $customer, float $amount, string $gateway, string $source): array
    {
        $intent = PaymentIntent::start($customer, $amount, $gateway, $source);
        $callbackUrl = route('payment.paybridge.callback.fallback', ['gateway' => $gateway]);

        $response = PayBridge::driver($gateway)->pay([
            'amount' => (float) $intent->amount,
            'transaction_id' => $intent->reference,
            'order_id' => $intent->reference,
            'currency' => 'BDT',
            'payer_reference' => $customer->customer_unique_id,
            'customer_name' => $customer->customer_name ?: 'Customer',
            'customer_email' => $customer->email ?: 'customer@isp.local',
            'customer_phone' => $customer->mobile ?: '01700000000',
            'callback_url' => $callbackUrl,
            'success_url' => $callbackUrl,
            'fail_url' => $callbackUrl,
            'cancel_url' => $callbackUrl,
        ]);

        // Some gateways replace our reference with their own.
        $theirs = $response['transaction_id'] ?? null;
        if ($theirs && $theirs !== $intent->reference) {
            $intent->update(['gateway_reference' => $theirs]);
        }

        session(['payment_intent_source' => $source]);

        return $response + ['intent' => $intent];
    }

    /**
     * Ask the gateway about a callback and credit the matching payment.
     *
     * Only the gateway's own reply is trusted. The request is just the trigger for asking.
     *
     * @return array{status: 'paid'|'rejected', message: string, intent?: PaymentIntent, transaction_id?: string}
     *
     * @throws \App\Exceptions\DuplicatePaymentException
     */
    public function confirm(string $gateway, array $request): array
    {
        $setting = self::activeGateway($gateway);
        if (! $setting) {
            return $this->reject($gateway, 'This payment gateway is not active.');
        }

        // Without a verification endpoint this driver accepts the callback's own word for it.
        if ($gateway === 'bangla_qr' && empty($setting->credentials['verify_url'])) {
            return $this->reject($gateway, 'Bangla QR has no verification URL configured, so payments must be confirmed by staff.');
        }

        $response = PayBridge::driver($gateway)->verify($request);
        $raw = $response['raw_response'] ?? [];

        if (empty($response['success'])) {
            return $this->reject($gateway, $response['message'] ?? 'Unable to verify payment.');
        }

        // The EPS driver falls back to the callback's own status when the gateway reply has none.
        if ($gateway === 'eps' && ! data_get($raw, 'transactionStatus') && ! data_get($raw, 'data.transactionStatus')
            && ! data_get($raw, 'status') && ! data_get($raw, 'data.status')) {
            return $this->reject($gateway, 'The gateway did not confirm a payment status.');
        }

        if (in_array($gateway, self::UNBOUND, true)) {
            return $this->reject($gateway, 'This gateway cannot confirm which bill was paid. Staff must confirm it.');
        }

        $references = array_map(fn ($key) => data_get($raw, $key), self::REFERENCE_KEYS);
        // Stripe takes this one from the callback URL, so it proves nothing there.
        if ($gateway !== 'stripe') {
            $references[] = $response['transaction_id'] ?? null;
        }

        $intent = PaymentIntent::findByReference($gateway, $references);
        if (! $intent || ! $intent->customer) {
            return $this->reject($gateway, 'No matching payment request was found.');
        }

        $verified = $response['amount'] ?? null;
        foreach (self::AMOUNT_KEYS as $key) {
            $verified ??= is_numeric(data_get($raw, $key)) ? (float) data_get($raw, $key) : null;
        }
        $currency = strtoupper((string) ($response['currency'] ?? '')) ?: 'BDT';

        if ($verified !== null && $currency === 'BDT' && abs((float) $verified - (float) $intent->amount) > 0.01) {
            Log::critical("Payment amount mismatch on {$gateway}: expected {$intent->amount}, gateway reported {$verified}", ['intent' => $intent->id]);

            return $this->reject($gateway, 'Payment amount mismatch detected.');
        }

        $trxId = (string) (data_get($raw, 'trxID') ?? data_get($raw, 'bank_tran_id') ?? $response['transaction_id'] ?? $intent->reference);

        $this->payments->processSuccessPayment($intent->customer, (float) $intent->amount, $gateway, $trxId, $intent);

        return ['status' => 'paid', 'message' => 'Payment received.', 'intent' => $intent->refresh(), 'transaction_id' => $trxId];
    }

    private function reject(string $gateway, string $message): array
    {
        Log::warning("Payment callback for [{$gateway}] not credited: {$message}");

        return ['status' => 'rejected', 'message' => $message];
    }
}
