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
            'incident_reports',
            'trailer_checks',
            'cars',
            'car_types',
            'car_colors',
            'car_unit_equipments',
            'route_templates',
            'shipments',
            's_o_s',
            'customers',
            'cargos',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'company_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('company_id')->nullable()->index();
                });

                DB::table($tableName)->whereNull('company_id')->update(['company_id' => 1]);
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'incident_reports',
            'trailer_checks',
            'cars',
            'car_types',
            'car_colors',
            'car_unit_equipments',
            'route_templates',
            'shipments',
            's_o_s',
            'customers',
            'cargos',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'company_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('company_id');
                });
            }
        }
    }
};
