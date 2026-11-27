<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Inventory Items Catalog & Stock
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. "VSOL 1-Port GPON ONU", "Cat6 UTP Cable 305m", "Mercusys AC1200 Router"
            $table->string('item_code')->unique()->nullable(); // SKU / Code
            $table->string('category')->default('onu'); // onu, router, fiber_cable, patch_cord, tj_box, splitter, media_converter, tool, other
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('unit')->default('pcs'); // pcs, meter, roll, box
            $table->decimal('purchase_price', 10, 2)->default(0.00);
            $table->decimal('selling_price', 10, 2)->default(0.00);
            $table->integer('stock_quantity')->default(0);
            $table->integer('alert_quantity')->default(5);
            $table->integer('warranty_months')->default(12);
            $table->text('description')->nullable();
            $table->string('status')->default('active'); // active, inactive
            $table->timestamps();
        });

        // 2. Customer Equipment Assignments (CPE Tracking)
        Schema::create('customer_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers_infos')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->string('item_type')->default('onu'); // onu, router, cable, other
            $table->string('device_name')->nullable();
            $table->string('serial_number')->nullable(); // Serial Number or MAC
            $table->string('mac_address')->nullable();
            $table->enum('ownership_type', ['company_provided', 'customer_owned', 'purchased_from_isp'])->default('company_provided');
            $table->decimal('deposit_or_charge', 10, 2)->default(0.00);
            $table->date('assigned_date')->nullable();
            $table->date('warranty_expiry_date')->nullable();
            $table->enum('status', ['active', 'returned', 'damaged', 'lost'])->default('active');
            $table->date('return_date')->nullable();
            $table->text('condition_notes')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_equipments');
        Schema::dropIfExists('inventory_items');
    }
};
