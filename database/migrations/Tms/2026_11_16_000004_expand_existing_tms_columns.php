<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('trailers', function (Blueprint $table) {
            if (!Schema::hasColumn('trailers', 'vehicle_type_id')) {
                $table->foreignId('vehicle_type_id')->nullable()->constrained('vehicle_types')->nullOnDelete();
            }
            if (!Schema::hasColumn('trailers', 'ownership_type')) {
                $table->string('ownership_type')->default('own_fleet');
            }
            if (!Schema::hasColumn('trailers', 'vendor_name')) {
                $table->string('vendor_name')->nullable();
            }
            if (!Schema::hasColumn('trailers', 'current_odometer_km')) {
                $table->unsignedBigInteger('current_odometer_km')->default(0);
            }
            if (!Schema::hasColumn('trailers', 'operational_status')) {
                $table->string('operational_status')->default('available');
            }
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->unsignedBigInteger('assistant_driver_id')->nullable()->change();
            if (!Schema::hasColumn('deliveries', 'operation_profile')) {
                $table->string('operation_profile')->default('CAR_CARRIER');
            }
            if (!Schema::hasColumn('deliveries', 'trip_type')) {
                $table->string('trip_type')->default('round_trip');
            }
            if (!Schema::hasColumn('deliveries', 'route_template_id')) {
                $table->foreignId('route_template_id')->nullable()->constrained('route_templates')->nullOnDelete();
            }
            if (!Schema::hasColumn('deliveries', 'start_odometer_km')) {
                $table->unsignedBigInteger('start_odometer_km')->nullable();
            }
            if (!Schema::hasColumn('deliveries', 'end_odometer_km')) {
                $table->unsignedBigInteger('end_odometer_km')->nullable();
            }
            if (!Schema::hasColumn('deliveries', 'parent_delivery_id')) {
                $table->foreignId('parent_delivery_id')->nullable()->constrained('deliveries')->nullOnDelete();
            }
        });

        Schema::table('delivery_pools', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_pools', 'stop_status')) {
                $table->string('stop_status')->default('pending');
            }
            if (!Schema::hasColumn('delivery_pools', 'planned_arrival_at')) {
                $table->dateTime('planned_arrival_at')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'planned_departure_at')) {
                $table->dateTime('planned_departure_at')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'actual_arrival_at')) {
                $table->dateTime('actual_arrival_at')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'actual_departure_at')) {
                $table->dateTime('actual_departure_at')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'distance_from_prev_km')) {
                $table->decimal('distance_from_prev_km', 8, 2)->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'checkin_latitude')) {
                $table->string('checkin_latitude')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'checkin_longitude')) {
                $table->string('checkin_longitude')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'is_within_geofence')) {
                $table->boolean('is_within_geofence')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'is_adhoc_stop')) {
                $table->boolean('is_adhoc_stop')->default(false);
            }
        });

        Schema::table('loading_details', function (Blueprint $table) {
            if (!Schema::hasColumn('loading_details', 'delivery_id')) {
                $table->foreignId('delivery_id')->nullable()->constrained('deliveries')->nullOnDelete();
            }
            if (!Schema::hasColumn('loading_details', 'pickup_pool_id')) {
                $table->foreignId('pickup_pool_id')->nullable()->constrained('delivery_pools')->nullOnDelete();
            }
            if (!Schema::hasColumn('loading_details', 'shipment_status')) {
                $table->string('shipment_status')->default('loaded');
            }
            if (!Schema::hasColumn('loading_details', 'client_name')) {
                $table->string('client_name')->nullable();
            }
            if (!Schema::hasColumn('loading_details', 'consignee_name')) {
                $table->string('consignee_name')->nullable();
            }
            if (!Schema::hasColumn('loading_details', 'consignee_phone')) {
                $table->string('consignee_phone')->nullable();
            }
            if (!Schema::hasColumn('loading_details', 'total_weight_kg')) {
                $table->decimal('total_weight_kg', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('loading_details', 'total_volume_cbm')) {
                $table->decimal('total_volume_cbm', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('loading_details', 'total_packages')) {
                $table->unsignedInteger('total_packages')->default(0);
            }
        });

        Schema::table('car_units', function (Blueprint $table) {
            $table->unsignedBigInteger('car_id')->nullable()->change();
            $table->unsignedBigInteger('car_color_id')->nullable()->change();
            $table->string('chassis_number')->nullable()->change();
            if (!Schema::hasColumn('car_units', 'item_category')) {
                $table->string('item_category')->default('vehicle_unit');
            }
            if (!Schema::hasColumn('car_units', 'item_name')) {
                $table->string('item_name')->nullable();
            }
            if (!Schema::hasColumn('car_units', 'sku_code')) {
                $table->string('sku_code')->nullable();
            }
            if (!Schema::hasColumn('car_units', 'quantity_planned')) {
                $table->decimal('quantity_planned', 10, 2)->default(1);
            }
            if (!Schema::hasColumn('car_units', 'quantity_loaded')) {
                $table->decimal('quantity_loaded', 10, 2)->default(1);
            }
            if (!Schema::hasColumn('car_units', 'quantity_delivered')) {
                $table->decimal('quantity_delivered', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('car_units', 'quantity_damaged')) {
                $table->decimal('quantity_damaged', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('car_units', 'uom')) {
                $table->string('uom')->default('UNIT');
            }
            if (!Schema::hasColumn('car_units', 'weight_kg')) {
                $table->decimal('weight_kg', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('car_units', 'volume_cbm')) {
                $table->decimal('volume_cbm', 10, 2)->default(0);
            }
        });

        Schema::table('unloadings', function (Blueprint $table) {
            if (!Schema::hasColumn('unloadings', 'delivery_outcome')) {
                $table->string('delivery_outcome')->default('delivered_full');
            }
            if (!Schema::hasColumn('unloadings', 'recipient_name')) {
                $table->string('recipient_name')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'recipient_role')) {
                $table->string('recipient_role')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'recipient_signature_path')) {
                $table->string('recipient_signature_path')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'pod_photo_path')) {
                $table->string('pod_photo_path')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'pod_sjkb_path')) {
                $table->string('pod_sjkb_path')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'failure_reason_code')) {
                $table->string('failure_reason_code')->nullable();
            }
            if (!Schema::hasColumn('unloadings', 'exception_note')) {
                $table->text('exception_note')->nullable();
            }
        });

        Schema::table('delivery_onroad_callings', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_onroad_callings', 'estimation_report_at')) {
                $table->dateTime('estimation_report_at')->nullable();
            }
            if (!Schema::hasColumn('delivery_onroad_callings', 'actual_report_at')) {
                $table->dateTime('actual_report_at')->nullable();
            }
            if (!Schema::hasColumn('delivery_onroad_callings', 'delivery_pool_id')) {
                $table->foreignId('delivery_pool_id')->nullable()->constrained('delivery_pools')->nullOnDelete();
            }
            if (!Schema::hasColumn('delivery_onroad_callings', 'latitude')) {
                $table->string('latitude')->nullable();
            }
            if (!Schema::hasColumn('delivery_onroad_callings', 'longitude')) {
                $table->string('longitude')->nullable();
            }
        });

        Schema::table('log_delivery_operator_pools', function (Blueprint $table) {
            if (!Schema::hasColumn('log_delivery_operator_pools', 'external_operator_name')) {
                $table->string('external_operator_name')->nullable();
            }
        });
    }

    public function down()
    {
        // Non-destructive expand migration
    }
};

