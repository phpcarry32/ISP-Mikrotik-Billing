<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    protected $table = 'inventory_items';

    protected $fillable = [
        'name',
        'item_code',
        'category',
        'brand',
        'model',
        'unit',
        'purchase_price',
        'selling_price',
        'stock_quantity',
        'alert_quantity',
        'warranty_months',
        'description',
        'status',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'alert_quantity' => 'integer',
        'warranty_months' => 'integer',
    ];

    public function assignedEquipments()
    {
        return $this->hasMany(CustomerEquipment::class, 'inventory_item_id');
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->alert_quantity;
    }
}
