<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'sos',
            'tracking_events',
            'vehicle_fuel_logs',
            'vehicle_location_logs',
            'vehicle_maintenances',
            'shipment_trip_legs',
            'delivery_status_histories',
            'delivery_asset_logs',
            'delivery_pools',
            'loadings',
            'loading_details',
            'unloadings',
            'car_units',
            'car_unit_equipment',
        ];

        foreach ($tables as $tbl) {
            if (Schema::hasTable($tbl) && !Schema::hasColumn($tbl, 'company_id')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->unsignedBigInteger('company_id')->nullable()->index();
                });
            }
        }

        // Backfill from deliveries.company_id
        foreach (['delivery_pools', 'loadings', 'unloadings', 'delivery_status_histories', 'delivery_asset_logs'] as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'delivery_id') && Schema::hasTable('deliveries')) {
                DB::statement("UPDATE {$tbl} SET company_id = (SELECT deliveries.company_id FROM deliveries WHERE deliveries.id = {$tbl}.delivery_id) WHERE {$tbl}.company_id IS NULL AND {$tbl}.delivery_id IS NOT NULL");
            }
        }

        // Backfill loading_details from loadings.company_id
        if (Schema::hasTable('loading_details') && Schema::hasColumn('loading_details', 'loading_id') && Schema::hasTable('loadings')) {
            DB::statement("UPDATE loading_details SET company_id = (SELECT loadings.company_id FROM loadings WHERE loadings.id = loading_details.loading_id) WHERE loading_details.company_id IS NULL AND loading_details.loading_id IS NOT NULL");
        }

        // Backfill shipment_trip_legs from shipments.company_id
        if (Schema::hasTable('shipment_trip_legs') && Schema::hasColumn('shipment_trip_legs', 'shipment_id') && Schema::hasTable('shipments')) {
            DB::statement("UPDATE shipment_trip_legs SET company_id = (SELECT shipments.company_id FROM shipments WHERE shipments.id = shipment_trip_legs.shipment_id) WHERE shipment_trip_legs.company_id IS NULL AND shipment_trip_legs.shipment_id IS NOT NULL");
        }

        // Backfill tracking_events from movement_orders or deliveries
        if (Schema::hasTable('tracking_events')) {
            if (Schema::hasColumn('tracking_events', 'movement_order_id') && Schema::hasTable('movement_orders')) {
                DB::statement("UPDATE tracking_events SET company_id = (SELECT movement_orders.company_id FROM movement_orders WHERE movement_orders.id = tracking_events.movement_order_id) WHERE tracking_events.company_id IS NULL AND tracking_events.movement_order_id IS NOT NULL");
            }
            if (Schema::hasColumn('tracking_events', 'delivery_id') && Schema::hasTable('deliveries')) {
                DB::statement("UPDATE tracking_events SET company_id = (SELECT deliveries.company_id FROM deliveries WHERE deliveries.id = tracking_events.delivery_id) WHERE tracking_events.company_id IS NULL AND tracking_events.delivery_id IS NOT NULL");
            }
        }

        // Backfill vehicle_* logs from trailers.company_id
        foreach (['vehicle_fuel_logs', 'vehicle_location_logs', 'vehicle_maintenances'] as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'trailer_id') && Schema::hasTable('trailers')) {
                DB::statement("UPDATE {$tbl} SET company_id = (SELECT trailers.company_id FROM trailers WHERE trailers.id = {$tbl}.trailer_id) WHERE {$tbl}.company_id IS NULL AND {$tbl}.trailer_id IS NOT NULL");
            }
        }

        // Fallback remaining NULL company_id to first company
        $defaultCompanyId = Schema::hasTable('companies')
            ? (DB::table('companies')->orderBy('id')->value('id') ?? 1)
            : 1;

        foreach ($tables as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'company_id')) {
                DB::table($tbl)->whereNull('company_id')->update(['company_id' => $defaultCompanyId]);
            }
        }
    }

    public function down(): void
    {
        // Safe non-destructive down
    }
};
