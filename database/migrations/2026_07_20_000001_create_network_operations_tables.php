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
        // 1. OLT Devices
        Schema::create('olt_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('brand')->default('huawei'); // huawei, zte, vsol, bdcom, generic
            $table->string('model')->nullable();
            $table->string('hardware_version')->nullable();
            $table->string('firmware_version')->nullable();
            $table->string('ip_address');
            $table->integer('snmp_port')->default(161);
            $table->string('snmp_community')->default('public');
            $table->string('snmp_version')->default('2c'); // 1, 2c, 3
            $table->integer('telnet_port')->nullable()->default(23);
            $table->integer('ssh_port')->nullable()->default(22);
            $table->string('username')->nullable();
            $table->text('password')->nullable(); // encrypted
            $table->string('enable_password')->nullable();
            $table->string('status')->default('unknown'); // online, offline, unreachable, auth_failed
            $table->timestamp('last_polled_at')->nullable();
            $table->text('last_error')->nullable();
            $table->integer('total_pons')->default(0);
            $table->integer('total_onus')->default(0);
            $table->integer('online_onus')->default(0);
            $table->integer('offline_onus')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. OLT PON Ports
        Schema::create('olt_pon_ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_device_id')->constrained('olt_devices')->cascadeOnDelete();
            $table->string('frame_slot_port'); // e.g. 0/1/1
            $table->string('port_name')->nullable(); // custom alias e.g. "Main Zone POP-1"
            $table->string('pon_type')->default('gpon'); // gpon, epon, xg-pon
            $table->string('admin_status')->default('up'); // up, down
            $table->string('oper_status')->default('up');
            $table->integer('max_onus')->default(128);
            $table->integer('registered_onus')->default(0);
            $table->integer('online_onus')->default(0);
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('tx_power', 5, 2)->nullable(); // OLT SFP Tx Power dBm
            $table->timestamps();

            $table->unique(['olt_device_id', 'frame_slot_port']);
        });

        // 3. ONUs / ONTs
        Schema::create('olt_onus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_device_id')->constrained('olt_devices')->cascadeOnDelete();
            $table->foreignId('olt_pon_port_id')->nullable()->constrained('olt_pon_ports')->nullOnDelete();
            $table->string('frame_slot_port'); // 0/1/1
            $table->integer('onu_id')->nullable(); // ONU ID on OLT (e.g. 15)
            $table->string('sn')->unique(); // Serial Number / MAC / LOID
            $table->string('loid')->nullable();
            $table->string('model')->nullable();
            $table->string('description')->nullable();
            $table->string('vlan')->nullable();
            $table->string('service_profile')->nullable();
            $table->string('status')->default('offline'); // online, offline, los, dying_gasp, unregistered
            
            // Optical Signal readings
            $table->decimal('rx_power', 5, 2)->nullable(); // ONU received optical power (dBm) - e.g. -21.45
            $table->decimal('tx_power', 5, 2)->nullable(); // ONU transmit power (dBm) - e.g. 2.10
            $table->decimal('olt_rx_power', 5, 2)->nullable(); // OLT received power from ONU (dBm)
            $table->decimal('voltage', 5, 2)->nullable(); // Volts
            $table->decimal('temperature', 5, 2)->nullable(); // Celsius
            $table->timestamp('last_signal_check_at')->nullable();
            $table->timestamp('last_online_at')->nullable();
            $table->timestamp('last_offline_at')->nullable();
            $table->string('last_down_reason')->nullable(); // dying-gasp, los, power-off, admin-down

            // Customer Mapping
            $table->string('customer_unique_id')->nullable()->index(); // links to CustomersInfo::customer_unique_id
            $table->string('pppoe_username')->nullable()->index();

            $table->timestamps();
            $table->softDeletes();
        });

        // 4. Optical Signal History
        Schema::create('olt_optical_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_onu_id')->constrained('olt_onus')->cascadeOnDelete();
            $table->decimal('rx_power', 5, 2)->nullable();
            $table->decimal('tx_power', 5, 2)->nullable();
            $table->decimal('olt_rx_power', 5, 2)->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('voltage', 5, 2)->nullable();
            $table->string('status')->nullable();
            $table->timestamp('checked_at')->useCurrent();

            $table->index(['olt_onu_id', 'checked_at']);
        });

        // 5. Network Alarms
        Schema::create('olt_network_alarms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_device_id')->constrained('olt_devices')->cascadeOnDelete();
            $table->foreignId('olt_onu_id')->nullable()->constrained('olt_onus')->nullOnDelete();
            $table->string('alarm_type'); // los, high_signal_loss, dying_gasp, olt_offline, pon_down
            $table->string('severity')->default('warning'); // critical, major, warning, info
            $table->text('message');
            $table->boolean('is_cleared')->default(false);
            $table->timestamp('cleared_at')->nullable();
            $table->timestamps();
        });

        // 6. Network Configuration Jobs (Audit & Background Tasks)
        Schema::create('olt_config_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_device_id')->constrained('olt_devices')->cascadeOnDelete();
            $table->foreignId('olt_onu_id')->nullable()->constrained('olt_onus')->nullOnDelete();
            $table->string('action'); // reboot_onu, check_signal, register_onu, update_vlan, backup_config
            $table->text('parameters')->nullable(); // json
            $table->string('status')->default('pending'); // pending, processing, completed, failed
            $table->text('log_output')->nullable();
            $table->string('initiated_by')->nullable(); // username
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('olt_config_jobs');
        Schema::dropIfExists('olt_network_alarms');
        Schema::dropIfExists('olt_optical_histories');
        Schema::dropIfExists('olt_onus');
        Schema::dropIfExists('olt_pon_ports');
        Schema::dropIfExists('olt_devices');
    }
};