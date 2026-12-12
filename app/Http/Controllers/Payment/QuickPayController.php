<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\CustomersInfo;
use App\Services\GatewayPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PayBridge\Payment\Models\PaymentGatewaySetting;

class QuickPayController extends Controller
{
    /**
     * Show the quick payment page for customers (No login required, accessed via link or portal).
     */
    public function show(Request $request)
    {
        $search = trim($request->get('search', ''));
        $customer = null;

        if ($search !== '') {
            $customer = CustomersInfo::with(['pppUser', 'package', 'billing'])
                ->where('customer_unique_id', $search)
                ->orWhere('mobile', $search)
                ->orWhereHas('pppUser', function ($q) use ($search) {
                    $q->where('username', $search);
                })
                ->first();
        }

        // Available active gateways
        $gateways = collect();
        if (class_exists(PaymentGatewaySetting::class)) {
            $gateways = PaymentGatewaySetting::where('is_active', true)
                ->orderBy('is_default', 'desc')
                ->orderBy('sort_order', 'asc')
                ->get();
        }

        return view('payment.quick_pay', compact('customer', 'search', 'gateways'));
    }

    /**
     * Initiate payment directly from QuickPay.
     */
    public function initiate(Request $request, GatewayPaymentService $gateways)
    {
        $request->validate([
            'customer_unique_id' => 'required',
            'amount' => 'required|numeric|min:1|max:99999999',
            'gateway' => 'required|string',
        ]);

        $customer = CustomersInfo::where('customer_unique_id', $request->customer_unique_id)->first();
        if (!$customer) {
            return back()->with('error', 'গ্রাহকের তথ্য খুঁজে পাওয়া যায়নি।');
        }

        $amount = (float) $request->amount;
        $gatewayCode = $request->gateway;

        if (! GatewayPaymentService::activeGateway($gatewayCode)) {
            return back()->with('error', 'পেমেন্ট গেটওয়েটি বর্তমানে সক্রিয় নয়।');
        }

        try {
            $response = $gateways->start($customer, $amount, $gatewayCode, 'quick_pay');

            if (! empty($response['success']) && ! empty($response['redirect_url'])) {
                return redirect()->away($response['redirect_url']);
            }

            Log::error('QuickPay initiation refused: '.($response['message'] ?? 'unknown'), ['gateway' => $gatewayCode]);

            return back()->with('error', 'পেমেন্ট গেটওয়েতে সংযোগ করা যাচ্ছে না।');
        } catch (\Throwable $e) {
            Log::error('QuickPay initiation failed: ' . $e->getMessage(), [
                'customer' => $customer->customer_unique_id,
                'gateway' => $gatewayCode,
                'exception' => $e
            ]);

            return back()->with('error', 'পেমেন্ট গেটওয়েতে সংযোগ করা যাচ্ছে না।');
        }
    }

}
