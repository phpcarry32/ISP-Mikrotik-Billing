<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\CustomersInfo;
use App\Models\OltOnu;
use App\Services\OltDrivers\OltDriverManager;
use Illuminate\Http\Request;

class CustomerDiagnosticsController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('q');
        $customer = null;
        $onu = null;
        $allMatchedCustomers = collect();

        if ($search) {
            $search = trim($search);

            // Find matching customers by ID, Mobile, Name, or PPPoE Username
            $allMatchedCustomers = CustomersInfo::with(['billing', 'package', 'oltOnus.device', 'oltOnus.ponPort', 'pppUser'])
                ->where('customer_unique_id', $search)
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhereHas('pppUser', function ($q) use ($search) {
                    $q->where('username', 'like', "%{$search}%");
                })
                ->get();

            // If not found in Customers directly, check if search is an ONU Serial Number
            if ($allMatchedCustomers->isEmpty()) {
                $onu = OltOnu::with(['device', 'ponPort', 'customer.billing', 'customer.package', 'customer.pppUser', 'opticalHistories' => function ($h) {
                    $h->latest('checked_at')->take(10);
                }])->where('sn', $search)->orWhere('loid', $search)->first();

                if ($onu && $onu->customer) {
                    $customer = $onu->customer;
                }
            } else {
                $customer = $allMatchedCustomers->first();
                $onu = $customer->primaryOnu;
                if ($onu) {
                    $onu->load(['device', 'ponPort', 'opticalHistories' => function ($h) {
                        $h->latest('checked_at')->take(10);
                    }]);
                }
            }

        }

        return view('network.diagnostics', compact('search', 'customer', 'onu', 'allMatchedCustomers'));
    }
}