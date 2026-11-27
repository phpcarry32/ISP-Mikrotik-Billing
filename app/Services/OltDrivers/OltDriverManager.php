<?php

namespace App\Services\OltDrivers;

use App\Models\OltDevice;
use InvalidArgumentException;

class OltDriverManager
{
    /**
     * Resolve appropriate driver instance for an OLT device
     */
    public static function make(OltDevice $device): OltDriverInterface
    {
        $brand = strtolower(trim($device->brand ?? 'generic'));

        return match ($brand) {
            'huawei' => new HuaweiOltDriver(),
            default => new GenericSnmpDriver(),
        };
    }
}