<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\CustomersInfo;
use App\Models\Invoice;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PayBridge\Payment\Facades\PayBridge;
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
    public function initiate(Request $request)
    {
        $request->validate([
            'customer_unique_id' => 'required',
            'amount' => 'required|numeric|min:1',
            'gateway' => 'required|string',
        ]);

        $customer = CustomersInfo::where('customer_unique_id', $request->customer_unique_id)->first();
        if (!$customer) {
            return back()->with('error', 'গ্রাহকের তথ্য খুঁজে পাওয়া যায়নি।');
        }

        $amount = (float) $request->amount;
        $gatewayCode = $request->gateway;

        $orderId = 'QP_' . $customer->customer_unique_id . '_' . time();
        $callbackUrl = route('payment.paybridge.callback.fallback', ['gateway' => $gatewayCode]);

        session([
            'paybridge_pending_payment' => [
                'order_id' => $orderId,
                'customer_id' => $customer->customer_unique_id,
                'customer_db_id' => $customer->id,
                'amount' => $amount,
                'gateway' => $gatewayCode,
                'source' => 'quick_pay',
            ],
        ]);

        try {
            $paybridge = PayBridge::driver($gatewayCode);
            $redirectUrl = $paybridge->initiate([
                'order_id' => $orderId,
                'amount' => $amount,
                'currency' => 'BDT',
                'customer_name' => $customer->customer_name ?? 'Valued Customer',
                'customer_email' => $customer->email ?? 'customer@isp.net',
                'customer_phone' => $customer->mobile ?? '',
                'callback_url' => $callbackUrl,
            ]);

            return redirect()->away($redirectUrl);
        } catch (\Throwable $e) {
            Log::error('QuickPay initiation failed: ' . $e->getMessage(), [
                'customer' => $customer->customer_unique_id,
                'gateway' => $gatewayCode,
                'exception' => $e
            ]);

            return back()->with('error', 'পেমেন্ট গেটওয়েতে সংযোগ করা যাচ্ছে না: ' . $e->getMessage());
        }
    }

}
