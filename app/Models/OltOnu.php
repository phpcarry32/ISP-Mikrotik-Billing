<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OltOnu extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'olt_device_id',
        'olt_pon_port_id',
        'frame_slot_port',
        'onu_id',
        'sn',
        'loid',
        'model',
        'description',
        'vlan',
        'service_profile',
        'status',
        'rx_power',
        'tx_power',
        'olt_rx_power',
        'voltage',
        'temperature',
        'last_signal_check_at',
        'last_online_at',
        'last_offline_at',
        'last_down_reason',
        'customer_unique_id',
        'pppoe_username',
    ];

    protected $casts = [
        'last_signal_check_at' => 'datetime',
        'last_online_at' => 'datetime',
        'last_offline_at' => 'datetime',
        'rx_power' => 'decimal:2',
        'tx_power' => 'decimal:2',
        'olt_rx_power' => 'decimal:2',
    ];

    public function device()
    {
        return $this->belongsTo(OltDevice::class, 'olt_device_id');
    }

    public function ponPort()
    {
        return $this->belongsTo(OltPonPort::class, 'olt_pon_port_id');
    }

    public function customer()
    {
        return $this->belongsTo(CustomersInfo::class, 'customer_unique_id', 'customer_unique_id');
    }

    public function opticalHistories()
    {
        return $this->hasMany(OltOpticalHistory::class, 'olt_onu_id');
    }

    public function alarms()
    {
        return $this->hasMany(OltNetworkAlarm::class, 'olt_onu_id');
    }

    /**
     * Determine optical signal health rating: normal, warning, critical
     * GPON standard ONU Rx: -8 dBm to -27 dBm is normal
     */
    public function getSignalStatusAttribute(): string
    {
        if ($this->status !== 'online' || is_null($this->rx_power)) {
            return 'offline';
        }

        $rx = (float) $this->rx_power;
        if ($rx >= -24.0 && $rx <= -10.0) {
            return 'optimal'; // Best green
        } elseif ($rx < -24.0 && $rx >= -27.0) {
            return 'warning'; // Low signal yellow
        } elseif ($rx < -27.0) {
            return 'critical'; // Poor / red
        } else {
            return 'high'; // > -10 dBm overpowered
        }
    }
}