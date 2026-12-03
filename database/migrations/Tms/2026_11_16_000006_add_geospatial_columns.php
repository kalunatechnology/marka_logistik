<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('delivery_pools', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_pools', 'leg_geometry_geojson')) {
                $table->longText('leg_geometry_geojson')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'dwell_time_minutes')) {
                $table->unsignedInteger('dwell_time_minutes')->nullable();
            }
            if (!Schema::hasColumn('delivery_pools', 'deviation_note')) {
                $table->text('deviation_note')->nullable();
            }
        });

        Schema::table('vehicle_types', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicle_types', 'height_cm')) {
                $table->unsignedInteger('height_cm')->nullable();
            }
            if (!Schema::hasColumn('vehicle_types', 'axle_weight_kg')) {
                $table->unsignedInteger('axle_weight_kg')->nullable();
            }
        });
    }

    public function down()
    {
        // Non-destructive geospatial expansion
    }
};

