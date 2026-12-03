<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('operation_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('cargo_schema')->default('VEHICLE_VIN'); // VEHICLE_VIN, STANDARD_PACKAGE, PALLETIZED, CONTAINER, BULK_LIQUID
            $table->string('route_topology')->default('SINGLE_PICKUP_MULTIDROP'); // SINGLE_P2P, SINGLE_PICKUP_MULTIDROP, MULTIPICKUP_MULTIDROP, HUB_AND_SPOKE_RELAY
            $table->string('completion_trigger')->default('ON_RETURN_TO_POOL'); // ON_RETURN_TO_POOL, ON_LAST_UNLOAD_POD, ON_HUB_HANDOVER
            $table->boolean('requires_assistant_driver')->default(false);
            $table->boolean('requires_pre_trip_wac')->default(true);
            $table->boolean('requires_health_apd_check')->default(true);
            $table->boolean('requires_rest_area_wac')->default(false);
            $table->boolean('requires_sop_behavior_check')->default(false);
            $table->boolean('requires_5_side_body_check')->default(false);
            $table->boolean('requires_seal_verification')->default(false);
            $table->boolean('requires_temperature_log')->default(false);
            $table->boolean('allows_external_vendor_fleet')->default(false);
            $table->boolean('allows_partial_or_failed_pod')->default(true);
            $table->json('enabled_detail_tabs')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number')->unique();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('client_name')->nullable();
            $table->string('operation_profile_code')->default('CAR_CARRIER');
            $table->foreignId('origin_location_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->foreignId('destination_location_id')->nullable()->constrained('location_pools')->nullOnDelete();
            $table->dateTime('requested_pickup_at')->nullable();
            $table->dateTime('requested_delivery_at')->nullable();
            $table->decimal('total_weight_kg', 12, 2)->default(0);
            $table->decimal('total_volume_cbm', 10, 2)->default(0);
            $table->unsignedInteger('total_pieces')->default(0);
            $table->string('shipment_status')->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shipment_trip_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->unsignedInteger('leg_sequence')->default(1);
            $table->foreignId('pickup_pool_id')->nullable()->constrained('delivery_pools')->nullOnDelete();
            $table->foreignId('drop_pool_id')->nullable()->constrained('delivery_pools')->nullOnDelete();
            $table->string('leg_type')->default('LINEHAUL'); // FIRST_MILE, LINEHAUL, LAST_MILE, BACKHAUL, RETURN_RTO
            $table->string('leg_status')->default('planned');
            $table->timestamps();
        });

        Schema::create('vehicle_fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trailer_id')->constrained('trailers')->cascadeOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained('deliveries')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->unsignedBigInteger('odometer_km')->default(0);
            $table->decimal('liters', 8, 2)->default(0);
            $table->decimal('cost_amount', 14, 2)->default(0);
            $table->string('receipt_photo_path')->nullable();
            $table->dateTime('filled_at');
            $table->timestamps();
        });

        Schema::create('vehicle_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trailer_id')->constrained('trailers')->cascadeOnDelete();
            $table->string('source_type')->default('SCHEDULED_CHECKUP'); // SCHEDULED_CHECKUP, FAILED_WAC, INCIDENT_REPORT
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('maintenance_type')->default('preventive'); // preventive, corrective, tire, hydraulic
            $table->text('description')->nullable();
            $table->unsignedBigInteger('odometer_at_service')->nullable();
            $table->unsignedBigInteger('next_service_odometer_km')->nullable();
            $table->date('next_service_date')->nullable();
            $table->decimal('cost_amount', 14, 2)->default(0);
            $table->string('status')->default('open'); // open, in_progress, completed
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('deliveries', function (Blueprint $table) {
            if (!Schema::hasColumn('deliveries', 'operation_profile_code')) {
                $table->string('operation_profile_code')->default('CAR_CARRIER');
            }
            if (!Schema::hasColumn('deliveries', 'planned_departure_at')) {
                $table->dateTime('planned_departure_at')->nullable();
            }
            if (!Schema::hasColumn('deliveries', 'planned_return_at')) {
                $table->dateTime('planned_return_at')->nullable();
            }
            if (!Schema::hasColumn('deliveries', 'is_backhaul_enabled')) {
                $table->boolean('is_backhaul_enabled')->default(false);
            }
        });

        Schema::table('location_pools', function (Blueprint $table) {
            if (!Schema::hasColumn('location_pools', 'location_category')) {
                $table->string('location_category')->default('GARAGE_POOL');
            }
            if (!Schema::hasColumn('location_pools', 'geofence_radius_meters')) {
                $table->unsignedInteger('geofence_radius_meters')->default(500);
            }
            if (!Schema::hasColumn('location_pools', 'city')) {
                $table->string('city')->nullable();
            }
            if (!Schema::hasColumn('location_pools', 'province')) {
                $table->string('province')->nullable();
            }
        });

        Schema::table('loadings', function (Blueprint $table) {
            if (!Schema::hasColumn('loadings', 'delivery_pool_id')) {
                $table->foreignId('delivery_pool_id')->nullable()->constrained('delivery_pools')->nullOnDelete();
            }
            if (!Schema::hasColumn('loadings', 'gate_in_at')) {
                $table->dateTime('gate_in_at')->nullable();
            }
            if (!Schema::hasColumn('loadings', 'gate_out_at')) {
                $table->dateTime('gate_out_at')->nullable();
            }
            if (!Schema::hasColumn('loadings', 'seal_number')) {
                $table->string('seal_number')->nullable();
            }
        });

        Schema::table('unloadings', function (Blueprint $table) {
            if (!Schema::hasColumn('unloadings', 'delivery_pool_id')) {
                $table->foreignId('delivery_pool_id')->nullable()->constrained('delivery_pools')->nullOnDelete();
            }
            if (!Schema::hasColumn('unloadings', 'unloading_type')) {
                $table->string('unloading_type')->default('FINAL_DELIVERY');
            }
            if (!Schema::hasColumn('unloadings', 'gate_in_at')) {
                $table->dateTime('gate_in_at')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'gate_out_at')) {
                $table->dateTime('gate_out_at')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'seal_number_verified')) {
                $table->boolean('seal_number_verified')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'temperature_celsius')) {
                $table->decimal('temperature_celsius', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'follow_up_action')) {
                $table->string('follow_up_action')->default('NONE');
            }
        });

        Schema::table('car_units', function (Blueprint $table) {
            if (!Schema::hasColumn('car_units', 'cargo_classification')) {
                $table->string('cargo_classification')->default('FINISHED_VEHICLE');
            }
            if (!Schema::hasColumn('car_units', 'barcode_number')) {
                $table->string('barcode_number')->nullable();
            }
            if (!Schema::hasColumn('car_units', 'qty_missing')) {
                $table->decimal('qty_missing', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('car_units', 'qty_returned')) {
                $table->decimal('qty_returned', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('car_units', 'handling_instructions')) {
                $table->string('handling_instructions')->nullable();
            }
        });

        Schema::table('trailler_title_questions', function (Blueprint $table) {
            if (!Schema::hasColumn('trailler_title_questions', 'vehicle_type_id')) {
                $table->foreignId('vehicle_type_id')->nullable()->constrained('vehicle_types')->nullOnDelete();
            }
        });
    }

    public function down()
    {
        // Non-destructive 7-pillars expansion
    }
};

