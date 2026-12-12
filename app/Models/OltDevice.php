<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OltDevice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'brand',
        'model',
        'hardware_version',
        'firmware_version',
        'ip_address',
        'snmp_port',
        'snmp_community',
        'snmp_version',
        'telnet_port',
        'ssh_port',
        'username',
        'password',
        'enable_password',
        'status',
        'last_polled_at',
        'last_error',
        'total_pons',
        'total_onus',
        'online_onus',
        'offline_onus',
    ];

    protected $hidden = ['username', 'password', 'enable_password', 'snmp_community'];

    protected $casts = [
        'last_polled_at' => 'datetime',
        'password' => 'encrypted',
        'enable_password' => 'encrypted',
    ];

    public function ponPorts()
    {
        return $this->hasMany(OltPonPort::class, 'olt_device_id');
    }

    public function onus()
    {
        return $this->hasMany(OltOnu::class, 'olt_device_id');
    }

    public function alarms()
    {
        return $this->hasMany(OltNetworkAlarm::class, 'olt_device_id');
    }

    public function configJobs()
    {
        return $this->hasMany(OltConfigJob::class, 'olt_device_id');
    }
}