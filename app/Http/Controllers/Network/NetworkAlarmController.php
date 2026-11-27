<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\OltNetworkAlarm;
use Illuminate\Http\Request;

class NetworkAlarmController extends Controller
{
    public function index(Request $request)
    {
        $query = OltNetworkAlarm::with(['device', 'onu'])->latest();

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_cleared', false);
            } elseif ($request->status === 'cleared') {
                $query->where('is_cleared', true);
            }
        }

        $alarms = $query->paginate(20);

        return view('network.alarms', compact('alarms'));
    }

    public function clear(OltNetworkAlarm $alarm)
    {
        $alarm->update([
            'is_cleared' => true,
            'cleared_at' => now(),
        ]);

        return back()->with('success', 'Alarm cleared.');
    }
}