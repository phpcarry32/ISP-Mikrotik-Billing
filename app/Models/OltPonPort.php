<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OltPonPort extends Model
{
    use HasFactory;

    protected $fillable = [
        'olt_device_id',
        'frame_slot_port',
        'port_name',
        'pon_type',
        'admin_status',
        'oper_status',
        'max_onus',
        'registered_onus',
        'online_onus',
        'temperature',
        'tx_power',
    ];

    public function device()
    {
        return $this->belongsTo(OltDevice::class, 'olt_device_id');
    }

    public function onus()
    {
        return $this->hasMany(OltOnu::class, 'olt_pon_port_id');
    }
}