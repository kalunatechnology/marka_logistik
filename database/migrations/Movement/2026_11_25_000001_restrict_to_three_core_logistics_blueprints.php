<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $allowedCodes = ['APP_3PL_UNIVERSAL', 'APP_WAREHOUSE_DIST', 'APP_COLD_CHAIN_FOOD'];

        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'app_blueprint_code')) {
            DB::table('companies')
                ->whereNull('app_blueprint_code')
                ->orWhereNotIn('app_blueprint_code', $allowedCodes)
                ->update(['app_blueprint_code' => 'APP_3PL_UNIVERSAL']);

            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('companies', function (Blueprint $table) {
                    $table->string('app_blueprint_code', 64)->default('APP_3PL_UNIVERSAL')->change();
                });
            }
        }

        if (Schema::hasTable('company_app_blueprints')) {
            DB::table('company_app_blueprints')
                ->whereNotIn('code', $allowedCodes)
                ->delete();
        }
    }

    public function down(): void
    {
        // Data restriction migration; no destructive rollback needed.
    }
};
