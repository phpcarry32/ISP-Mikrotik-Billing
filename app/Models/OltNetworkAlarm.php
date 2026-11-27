<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OltNetworkAlarm extends Model
{
    use HasFactory;

    protected $fillable = [
        'olt_device_id',
        'olt_onu_id',
        'alarm_type',
        'severity',
        'message',
        'is_cleared',
        'cleared_at',
    ];

    protected $casts = [
        'is_cleared' => 'boolean',
        'cleared_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(OltDevice::class, 'olt_device_id');
    }

    public function onu()
    {
        return $this->belongsTo(OltOnu::class, 'olt_onu_id');
    }
}