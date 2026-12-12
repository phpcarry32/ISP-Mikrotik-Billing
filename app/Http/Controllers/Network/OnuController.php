<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\OltOnu;
use App\Models\OltDevice;
use App\Models\OltPonPort;
use App\Models\OltOpticalHistory;
use App\Models\OltConfigJob;
use App\Models\CustomersInfo;
use App\Services\OltDrivers\OltDriverManager;
use Illuminate\Http\Request;

class OnuController extends Controller
{
    public function index(Request $request)
    {
        $query = OltOnu::with(['device', 'ponPort', 'customer']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('signal')) {
            if ($request->signal === 'optimal') {
                $query->whereBetween('rx_power', [-24.0, -10.0]);
            } elseif ($request->signal === 'warning') {
                $query->whereBetween('rx_power', [-27.0, -24.01]);
            } elseif ($request->signal === 'critical') {
                $query->where('rx_power', '<', -27.0);
            }
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('sn', 'like', "%{$s}%")
                  ->orWhere('customer_unique_id', 'like', "%{$s}%")
                  ->orWhere('pppoe_username', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        $onus = $query->latest('last_signal_check_at')->paginate(20);
        $devices = OltDevice::all();

        return view('network.onus.index', compact('onus', 'devices'));
    }

    public function show(OltOnu $onu)
    {
        $onu->load(['device', 'ponPort', 'customer.pppUser', 'opticalHistories' => function ($q) {
            $q->latest('checked_at')->take(30);
        }]);

        return view('network.onus.show', compact('onu'));
    }

    public function pending()
    {
        $pendingOnus = OltOnu::where('status', 'unregistered')
            ->orWhereNull('customer_unique_id')
            ->with(['device', 'ponPort'])
            ->latest()
            ->paginate(15);

        return view('network.onus.pending', compact('pendingOnus'));
    }

    public function checkSignal(OltOnu $onu)
    {
        if (! $onu->device) {
            return back()->with('error', 'The OLT of this ONU no longer exists.');
        }

        $info = OltDriverManager::make($onu->device)->getOnuOpticalInfo($onu);

        if ($info['success']) {
            $onu->update([
                'rx_power' => $info['rx_power'],
                'tx_power' => $info['tx_power'],
                'olt_rx_power' => $info['olt_rx_power'] ?? null,
                'voltage' => $info['voltage'] ?? null,
                'temperature' => $info['temperature'] ?? null,
                'last_signal_check_at' => now(),
                'status' => $info['status'] ?? $onu->status,
            ]);

            // Save historical snapshot
            OltOpticalHistory::create([
                'olt_onu_id' => $onu->id,
                'rx_power' => $info['rx_power'],
                'tx_power' => $info['tx_power'],
                'olt_rx_power' => $info['olt_rx_power'] ?? null,
                'temperature' => $info['temperature'] ?? null,
                'voltage' => $info['voltage'] ?? null,
                'status' => $info['status'] ?? $onu->status,
                'checked_at' => now(),
            ]);

            return back()->with('success', "Optical signal checked: Rx {$info['rx_power']} dBm, Tx {$info['tx_power']} dBm.");
        }

        return back()->with('error', $info['message'] ?? 'Could not retrieve optical signal.');
    }

    public function reboot(OltOnu $onu)
    {
        if (! $onu->device) {
            return back()->with('error', 'The OLT of this ONU no longer exists.');
        }

        $res = OltDriverManager::make($onu->device)->rebootOnu($onu);

        OltConfigJob::create([
            'olt_device_id' => $onu->olt_device_id,
            'olt_onu_id' => $onu->id,
            'action' => 'reboot_onu',
            'status' => $res['success'] ? 'completed' : 'failed',
            'log_output' => $res['message'] ?? '',
            'initiated_by' => auth()->user()->name ?? 'System',
        ]);

        return back()->with($res['success'] ? 'success' : 'error', $res['message']);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'onu_id' => 'required|exists:olt_onus,id',
            'customer_unique_id' => 'required|exists:customers_infos,customer_unique_id',
            'vlan' => 'nullable|string|max:20',
        ]);

        $onu = OltOnu::findOrFail($validated['onu_id']);
        $customer = CustomersInfo::where('customer_unique_id', $validated['customer_unique_id'])->first();

        if (! $customer) {
            return back()->with('error', 'This customer was deleted.');
        }

        // This only links the records. The ONU is not configured on the OLT, so it is not "online".
        $onu->update([
            'customer_unique_id' => $customer->customer_unique_id,
            'pppoe_username' => $customer->pppUser?->username,
            'vlan' => $validated['vlan'] ?? $onu->vlan,
            'status' => $onu->status === 'unregistered' ? 'offline' : $onu->status,
        ]);

        return back()->with('success', "ONU {$onu->sn} linked with customer {$customer->customer_name} ({$customer->customer_unique_id}) in billing. It was not configured on the OLT; do that on the OLT itself.");

    }
}