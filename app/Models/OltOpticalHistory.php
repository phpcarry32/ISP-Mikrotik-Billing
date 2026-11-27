<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OltOpticalHistory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'olt_onu_id',
        'rx_power',
        'tx_power',
        'olt_rx_power',
        'temperature',
        'voltage',
        'status',
        'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'rx_power' => 'decimal:2',
        'tx_power' => 'decimal:2',
        'olt_rx_power' => 'decimal:2',
    ];

    public function onu()
    {
        return $this->belongsTo(OltOnu::class, 'olt_onu_id');
    }
}