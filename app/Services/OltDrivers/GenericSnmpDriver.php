<?php

namespace App\Services\OltDrivers;

use App\Models\OltDevice;
use App\Models\OltOnu;
use Exception;
use Illuminate\Support\Facades\Log;

class GenericSnmpDriver implements OltDriverInterface
{
    /**
     * Standard GPON/EPON MIB OIDs commonly supported across OLT vendors
     */
    protected const OID_SYS_DESCR = '.1.3.6.1.2.1.1.1.0';
    protected const OID_SYS_UPTIME = '.1.3.6.1.2.1.1.3.0';

    public function testConnection(OltDevice $device): array
    {
        if (!function_exists('snmp2_get') && !function_exists('snmpget')) {
            // PHP SNMP extension may not be active; fall back to network socket probe
            return $this->socketProbe($device);
        }

        try {
            $community = $device->snmp_community ?: 'public';
            $timeout = 2000000; // 2 sec
            $retries = 1;

            $sysDescr = @snmp2_get($device->ip_address . ':' . ($device->snmp_port ?: 161), $community, self::OID_SYS_DESCR, $timeout, $retries);

            if ($sysDescr !== false) {
                return [
                    'success' => true,
                    'message' => 'SNMP connection successful: ' . clean_snmp_value($sysDescr),
                    'hardware' => clean_snmp_value($sysDescr),
                ];
            }

            return $this->socketProbe($device);
        } catch (Exception $e) {
            return $this->socketProbe($device, $e->getMessage());
        }
    }

    protected function socketProbe(OltDevice $device, ?string $priorError = null): array
    {
        $ports = array_filter([$device->snmp_port ?: 161, $device->telnet_port ?: 23, $device->ssh_port ?: 22]);
        $reachablePort = null;

        foreach ($ports as $port) {
            $fp = @fsockopen($device->ip_address, (int) $port, $errno, $errstr, 2);
            if ($fp) {
                fclose($fp);
                $reachablePort = $port;
                break;
            }
        }

        if ($reachablePort) {
            return [
                'success' => true,
                'message' => "IP {$device->ip_address} answers on port {$reachablePort}, but SNMP was not verified (" . ($priorError ?: 'no SNMP reply') . ').',
            ];
        }

        return [
            'success' => false,
            'message' => "OLT {$device->ip_address} is unreachable. Check network routing and firewall.",
        ];
    }

    /**
     * Only the connection test talks to the OLT. The vendor specific parts below are not written yet,
     * so they must say so: a made-up reading or reboot would mislead a technician.
     */
    protected function notSupported(string $what): array
    {
        return [
            'success' => false,
            'supported' => false,
            'message' => "{$what} is not supported for this OLT yet. Nothing was sent to the device.",
        ];
    }

    public function syncPonPorts(OltDevice $device): array
    {
        return $this->notSupported('Reading PON ports');
    }

    public function syncOnus(OltDevice $device): array
    {
        return $this->notSupported('Reading ONUs');
    }

    public function getOnuOpticalInfo(OltOnu $onu): array
    {
        return $this->notSupported('Reading the optical signal');
    }

    public function getPendingOnus(OltDevice $device): array
    {
        return $this->notSupported('Discovering new ONUs');
    }

    public function rebootOnu(OltOnu $onu): array
    {
        return $this->notSupported('Rebooting an ONU');
    }
}

if (!function_exists('clean_snmp_value')) {
    function clean_snmp_value($val) {
        if (!is_string($val)) return (string) $val;
        return trim(preg_replace('/^(STRING|INTEGER|Counter32|Gauge32|Timeticks):\s*/i', '', $val), " \"\t\n\r");
    }
}