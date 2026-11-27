<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerEquipment extends Model
{
    use HasFactory;

    protected $table = 'customer_equipments';

    protected $fillable = [
        'customer_id',
        'inventory_item_id',
        'item_type',
        'device_name',
        'serial_number',
        'mac_address',
        'ownership_type',
        'deposit_or_charge',
        'assigned_date',
        'warranty_expiry_date',
        'status',
        'return_date',
        'condition_notes',
        'assigned_by',
    ];

    protected $casts = [
        'deposit_or_charge' => 'decimal:2',
        'assigned_date' => 'date',
        'warranty_expiry_date' => 'date',
        'return_date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(CustomersInfo::class, 'customer_id');
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
