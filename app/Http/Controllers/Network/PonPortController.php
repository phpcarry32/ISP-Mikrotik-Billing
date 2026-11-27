<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\OltPonPort;
use App\Models\OltDevice;
use Illuminate\Http\Request;

class PonPortController extends Controller
{
    public function index(Request $request)
    {
        $query = OltPonPort::with('device')->withCount('onus');

        if ($request->filled('olt_id')) {
            $query->where('olt_device_id', $request->olt_id);
        }

        $ports = $query->latest()->paginate(20);
        $devices = OltDevice::all();

        return view('network.pons.index', compact('ports', 'devices'));
    }

    public function show(OltPonPort $pon)
    {
        $pon->load(['device', 'onus.customer']);
        return view('network.pons.show', compact('pon'));
    }
}