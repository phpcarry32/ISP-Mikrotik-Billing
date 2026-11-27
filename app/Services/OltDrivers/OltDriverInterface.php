<?php

namespace App\Services\OltDrivers;

use App\Models\OltDevice;
use App\Models\OltOnu;

interface OltDriverInterface
{
    /**
     * Test basic network reachability and credentials
     */
    public function testConnection(OltDevice $device): array;

    /**
     * Sync list of PON ports and overall device statistics
     */
    public function syncPonPorts(OltDevice $device): array;

    /**
     * Discover registered ONUs and optical signals
     */
    public function syncOnus(OltDevice $device): array;

    /**
     * Fetch real-time optical power (Rx/Tx, voltage, temp) for a specific ONU
     */
    public function getOnuOpticalInfo(OltOnu $onu): array;

    /**
     * Find unconfigured / pending ONUs awaiting registration
     */
    public function getPendingOnus(OltDevice $device): array;

    /**
     * Reboot an ONU
     */
    public function rebootOnu(OltOnu $onu): array;
}