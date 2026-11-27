<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\OltDevice;
use App\Models\OltPonPort;
use App\Models\OltOnu;
use App\Models\OltNetworkAlarm;
use App\Models\OltConfigJob;
use Illuminate\Http\Request;

class NetworkDashboardController extends Controller
{
    public function index()
    {
        // 1. Device Counts & Health
        $totalOlts = OltDevice::count();
        $onlineOlts = OltDevice::where('status', 'online')->count();
        $offlineOlts = OltDevice::where('status', '!=', 'online')->count();

        // 2. PON Ports
        $totalPons = OltPonPort::count();
        $activePons = OltPonPort::where('oper_status', 'up')->count();

        // 3. ONU Stats
        $totalOnus = OltOnu::count();
        $onlineOnus = OltOnu::where('status', 'online')->count();
        $offlineOnus = OltOnu::where('status', '!=', 'online')->count();
        $losOnus = OltOnu::where('status', 'los')->count();

        // 4. Optical Signal Distribution (Rx Power)
        // Optimal: -10 to -24 dBm
        // Warning: -24.01 to -27 dBm
        // Critical: < -27 dBm (Weak) or > -10 dBm (Overload)
        $optimalSignal = OltOnu::where('status', 'online')
            ->whereBetween('rx_power', [-24.0, -10.0])
            ->count();

        $warningSignal = OltOnu::where('status', 'online')
            ->whereBetween('rx_power', [-27.0, -24.01])
            ->count();

        $criticalSignal = OltOnu::where('status', 'online')
            ->where('rx_power', '<', -27.0)
            ->count();

        // 5. Active Alarms
        $activeAlarms = OltNetworkAlarm::with(['device', 'onu'])
            ->where('is_cleared', false)
            ->latest()
            ->take(10)
            ->get();

        // 6. Recent Config & Activity Jobs
        $recentJobs = OltConfigJob::with(['device', 'onu'])
            ->latest()
            ->take(8)
            ->get();

        // 7. OLT Devices List with summarized status
        $oltDevices = OltDevice::withCount(['ponPorts', 'onus'])
            ->latest()
            ->get();

        return view('network.dashboard', compact(
            'totalOlts',
            'onlineOlts',
            'offlineOlts',
            'totalPons',
            'activePons',
            'totalOnus',
            'onlineOnus',
            'offlineOnus',
            'losOnus',
            'optimalSignal',
            'warningSignal',
            'criticalSignal',
            'activeAlarms',
            'recentJobs',
            'oltDevices'
        ));
    }
}