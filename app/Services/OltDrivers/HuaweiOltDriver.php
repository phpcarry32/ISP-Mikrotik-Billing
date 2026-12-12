<?php

namespace App\Services\OltDrivers;

use App\Models\OltDevice;

/**
 * Only the connection test works. For a later implementation of the rest:
 * ONT optical values are SNMP columns below 1.3.6.1.4.1.2011.6.128.1.1.2.23.1 (temperature .2,
 * voltage .3, Rx .4, Tx .5) or CLI "display ont optical-info {port} {onu-id}"; reboot is CLI
 * "ont reset {port} {onu-id}". These OIDs are not verified against a device.
 */
class HuaweiOltDriver extends GenericSnmpDriver
{
    public function testConnection(OltDevice $device): array
    {
        $base = parent::testConnection($device);
        if ($base['success']) {
            $base['driver'] = 'Huawei GPON';
        }
        return $base;
    }
}
