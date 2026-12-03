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
        Schema::table('movement_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('movement_orders', 'origin_lat')) {
                $table->decimal('origin_lat', 10, 7)->nullable()->after('origin_label');
            }
            if (!Schema::hasColumn('movement_orders', 'origin_lng')) {
                $table->decimal('origin_lng', 10, 7)->nullable()->after('origin_lat');
            }
            if (!Schema::hasColumn('movement_orders', 'destination_lat')) {
                $table->decimal('destination_lat', 10, 7)->nullable()->after('destination_label');
            }
            if (!Schema::hasColumn('movement_orders', 'destination_lng')) {
                $table->decimal('destination_lng', 10, 7)->nullable()->after('destination_lat');
            }
            if (!Schema::hasColumn('movement_orders', 'route_stops')) {
                $table->json('route_stops')->nullable()->after('destination_lng');
            }
            if (!Schema::hasColumn('movement_orders', 'route_geometry')) {
                $table->json('route_geometry')->nullable()->after('route_stops');
            }
            if (!Schema::hasColumn('movement_orders', 'estimated_duration_min')) {
                $table->unsignedInteger('estimated_duration_min')->nullable()->after('planned_distance_km');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movement_orders', function (Blueprint $table) {
            $columns = [];
            foreach (['origin_lat', 'origin_lng', 'destination_lat', 'destination_lng', 'route_stops', 'route_geometry', 'estimated_duration_min'] as $col) {
                if (Schema::hasColumn('movement_orders', $col)) {
                    $columns[] = $col;
                }
            }
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
