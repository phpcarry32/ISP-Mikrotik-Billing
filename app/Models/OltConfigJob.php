<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OltConfigJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'olt_device_id',
        'olt_onu_id',
        'action',
        'parameters',
        'status',
        'log_output',
        'initiated_by',
    ];

    protected $casts = [
        'parameters' => 'array',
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