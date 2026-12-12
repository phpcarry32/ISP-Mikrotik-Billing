<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OltDevice;
use App\Models\OltOnu;
use App\Models\OltOpticalHistory;
use App\Models\OltNetworkAlarm;
use App\Services\OltDrivers\OltDriverManager;

class PollOltSignalsCommand extends Command
{
    protected $signature = 'network:poll-signals';
    protected $description = 'Background SNMP worker polling optical power signals and health from active OLTs';

    public function handle()
    {
        $devices = OltDevice::where('status', 'online')->get();
        $this->info("Starting signal poll across {$devices->count()} active OLT(s)...");

        $read = 0;

        foreach ($devices as $device) {
            $driver = OltDriverManager::make($device);
            $onus = $device->onus()->where('status', 'online')->get();

            $this->line("Polling OLT: {$device->name} ({$onus->count()} ONUs)");

            foreach ($onus as $onu) {
                try {
                    $info = $driver->getOnuOpticalInfo($onu);

                    if (! $info['success']) {
                        // Same answer for every ONU of this OLT.
                        if (($info['supported'] ?? true) === false) {
                            $this->warn("{$device->name}: {$info['message']}");
                            break;
                        }
                        $this->error("ONU {$onu->sn}: ".($info['message'] ?? 'no reading'));
                        continue;
                    }

                    if ($info['success']) {
                        $read++;
                        $rx = (float) $info['rx_power'];
                        $tx = (float) $info['tx_power'];

                        $onu->update([
                            'rx_power' => $rx,
                            'tx_power' => $tx,
                            'olt_rx_power' => $info['olt_rx_power'] ?? null,
                            'voltage' => $info['voltage'] ?? null,
                            'temperature' => $info['temperature'] ?? null,
                            'last_signal_check_at' => now(),
                        ]);

                        OltOpticalHistory::create([
                            'olt_onu_id' => $onu->id,
                            'rx_power' => $rx,
                            'tx_power' => $tx,
                            'olt_rx_power' => $info['olt_rx_power'] ?? null,
                            'temperature' => $info['temperature'] ?? null,
                            'voltage' => $info['voltage'] ?? null,
                            'status' => $onu->status,
                            'checked_at' => now(),
                        ]);

                        // Optical Loss / Attenuation Alarm Trigger
                        if ($rx < -27.0) {
                            OltNetworkAlarm::create([
                                'olt_device_id' => $device->id,
                                'olt_onu_id' => $onu->id,
                                'alarm_type' => 'high_attenuation',
                                'severity' => 'critical',
                                'message' => "High optical attenuation on ONU {$onu->sn} ({$rx} dBm)",
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    $this->error("Failed polling ONU {$onu->sn}: " . $e->getMessage());
                }
            }
        }

        $this->info("Signal polling finished: {$read} ONU reading(s) stored.");
        return 0;
    }
}