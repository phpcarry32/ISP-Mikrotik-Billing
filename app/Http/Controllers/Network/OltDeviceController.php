<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\OltDevice;
use App\Models\OltPonPort;
use App\Models\OltOnu;
use App\Models\OltConfigJob;
use App\Services\OltDrivers\OltDriverManager;
use Illuminate\Http\Request;

class OltDeviceController extends Controller
{
    public function index()
    {
        $devices = OltDevice::withCount(['ponPorts', 'onus'])->latest()->paginate(15);
        return view('network.olts.index', compact('devices'));
    }

    public function create()
    {
        return view('network.olts.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'brand' => 'required|string',
            'model' => 'nullable|string',
            'ip_address' => 'required|ip',
            'snmp_port' => 'nullable|integer|min:1|max:65535',
            'snmp_community' => 'nullable|string',
            'snmp_version' => 'nullable|string',
            'telnet_port' => 'nullable|integer|min:1|max:65535',
            'ssh_port' => 'nullable|integer|min:1|max:65535',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'enable_password' => 'nullable|string',
        ]);

        // Blank fields fall back to the database defaults (SNMP columns cannot be empty).
        $device = OltDevice::create(array_filter($validated, fn ($value) => filled($value)));

        return redirect()->route('network.olts.index')->with('success', "OLT device '{$device->name}' registered successfully.");
    }

    public function show(OltDevice $olt)
    {
        $olt->load(['ponPorts' => function ($q) {
            $q->withCount('onus');
        }]);

        return view('network.olts.show', compact('olt'));
    }

    public function edit(OltDevice $olt)
    {
        return view('network.olts.edit', compact('olt'));
    }

    public function update(Request $request, OltDevice $olt)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'brand' => 'required|string',
            'model' => 'nullable|string',
            'ip_address' => 'required|ip',
            'snmp_port' => 'nullable|integer|min:1|max:65535',
            'snmp_community' => 'nullable|string',
            'snmp_version' => 'nullable|string',
            'telnet_port' => 'nullable|integer|min:1|max:65535',
            'ssh_port' => 'nullable|integer|min:1|max:65535',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'enable_password' => 'nullable|string',
        ]);

        // Blank means "keep": secrets are never shown in the form, the SNMP columns cannot be empty.
        foreach (['password', 'enable_password', 'snmp_port', 'snmp_community', 'snmp_version'] as $field) {
            if (blank($validated[$field] ?? null)) {
                unset($validated[$field]);
            }
        }

        $olt->update($validated);

        return redirect()->route('network.olts.index')->with('success', "OLT device updated successfully.");
    }

    public function destroy(OltDevice $olt)
    {
        $name = $olt->name;
        $olt->delete();
        return redirect()->route('network.olts.index')->with('success', "OLT '{$name}' deleted.");
    }

    public function testConnection(OltDevice $olt)
    {
        $driver = OltDriverManager::make($olt);
        $result = $driver->testConnection($olt);

        $olt->update([
            'status' => $result['success'] ? 'online' : 'offline',
            'last_polled_at' => now(),
            'last_error' => $result['success'] ? null : ($result['message'] ?? 'Connection error'),
        ]);

        OltConfigJob::create([
            'olt_device_id' => $olt->id,
            'action' => 'test_connection',
            'status' => $result['success'] ? 'completed' : 'failed',
            'log_output' => $result['message'],
            'initiated_by' => auth()->user()->name ?? 'System',
        ]);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function syncDevice(OltDevice $olt)
    {
        $driver = OltDriverManager::make($olt);
        $ports = $driver->syncPonPorts($olt);
        $onus = $ports['success'] ? $driver->syncOnus($olt) : $ports;

        OltConfigJob::create([
            'olt_device_id' => $olt->id,
            'action' => 'sync_device',
            'status' => $onus['success'] ? 'completed' : 'failed',
            'log_output' => $onus['message'],
            'initiated_by' => auth()->user()->name ?? 'System',
        ]);

        if ($onus['success']) {
            $olt->update(['status' => 'online', 'last_polled_at' => now()]);
        }

        return back()->with($onus['success'] ? 'success' : 'error', $onus['message']);
    }
}