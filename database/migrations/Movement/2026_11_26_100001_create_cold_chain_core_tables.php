<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. cold_chambers
        if (!Schema::hasTable('cold_chambers')) {
            Schema::create('cold_chambers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('location_pool_id')->nullable()->index();
                $table->string('code', 32);
                $table->string('name');
                $table->string('temp_regime', 32)->default('FROZEN'); // FROZEN, CHILLED, COOL_ROOM, BLAST_FREEZER, ANTE_ROOM
                $table->decimal('target_min_c', 6, 2);
                $table->decimal('target_max_c', 6, 2);
                $table->unsignedInteger('capacity_pallets')->default(0);
                $table->unsignedInteger('occupied_pallets')->default(0);
                $table->decimal('current_temp_c', 6, 2)->nullable();
                $table->decimal('current_humidity_pct', 5, 2)->nullable();
                $table->string('status', 24)->default('NORMAL'); // NORMAL, WARNING, EXCURSION, MAINTENANCE
                $table->dateTime('last_ping_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'code']);
                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('location_pool_id')->references('id')->on('location_pools')->nullOnDelete();
            });
        }

        // 2. cold_iot_sensors
        if (!Schema::hasTable('cold_iot_sensors')) {
            Schema::create('cold_iot_sensors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('sensor_code', 64)->unique();
                $table->string('device_type', 32); // CHAMBER_PROBE, REEFER_LOGGER, DOOR_MAGNET, HANDHELD_EPOD
                $table->string('assigned_type', 32)->nullable(); // CHAMBER, TRAILER, COMPARTMENT
                $table->unsignedBigInteger('assigned_id')->nullable();
                $table->string('calibration_cert_no', 64)->nullable();
                $table->date('calibrated_at')->nullable();
                $table->date('calibration_due_at')->nullable()->index();
                $table->unsignedTinyInteger('battery_pct')->nullable();
                $table->boolean('is_active')->default(true);
                $table->dateTime('last_seen_at')->nullable();
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            });
        }

        // 3. reefer_compartments
        if (!Schema::hasTable('reefer_compartments')) {
            Schema::create('reefer_compartments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('trailer_id');
                $table->string('compartment_code', 32); // COMP-FRONT, COMP-REAR, etc.
                $table->string('name');
                $table->string('temp_regime', 32)->default('FROZEN'); // FROZEN, CHILLED, COOL_ROOM
                $table->decimal('min_temp_c', 6, 2);
                $table->decimal('max_temp_c', 6, 2);
                $table->decimal('max_weight_kg', 10, 2)->nullable();
                $table->unsignedInteger('max_pallets')->nullable();
                $table->unsignedBigInteger('sensor_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['trailer_id', 'compartment_code']);
                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('trailer_id')->references('id')->on('trailers')->cascadeOnDelete();
                $table->foreign('sensor_id')->references('id')->on('cold_iot_sensors')->nullOnDelete();
            });
        }

        // 4. cold_inventory_batches
        if (!Schema::hasTable('cold_inventory_batches')) {
            Schema::create('cold_inventory_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('cold_chamber_id');
                $table->string('sku_code', 64)->index();
                $table->string('sku_name');
                $table->string('batch_lot_number', 100)->index();
                $table->string('uom', 24)->default('KG');
                $table->decimal('qty_on_hand', 14, 3)->default(0);
                $table->decimal('qty_reserved', 14, 3)->default(0);
                $table->string('temp_regime', 32)->default('FROZEN');
                $table->date('manufactured_at')->nullable();
                $table->date('expired_at')->index();
                $table->string('qc_status', 24)->default('RELEASED'); // RELEASED, HOLD_QC, QUARANTINED, RECALLED
                $table->string('coa_number', 64)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'batch_lot_number', 'sku_code']);
                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('cold_chamber_id')->references('id')->on('cold_chambers')->cascadeOnDelete();
            });
        }

        // 5. cold_batch_allocations
        if (!Schema::hasTable('cold_batch_allocations')) {
            Schema::create('cold_batch_allocations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('movement_order_id');
                $table->unsignedBigInteger('cold_inventory_batch_id');
                $table->unsignedBigInteger('reefer_compartment_id')->nullable();
                $table->decimal('allocated_qty', 14, 3);
                $table->boolean('is_fefo_optimal')->default(true);
                $table->string('override_reason', 255)->nullable();
                $table->unsignedBigInteger('allocated_by')->nullable();
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('movement_order_id')->references('id')->on('movement_orders')->cascadeOnDelete();
                $table->foreign('cold_inventory_batch_id')->references('id')->on('cold_inventory_batches')->cascadeOnDelete();
                $table->foreign('reefer_compartment_id')->references('id')->on('reefer_compartments')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cold_batch_allocations');
        Schema::dropIfExists('cold_inventory_batches');
        Schema::dropIfExists('reefer_compartments');
        Schema::dropIfExists('cold_iot_sensors');
        Schema::dropIfExists('cold_chambers');
    }
};
