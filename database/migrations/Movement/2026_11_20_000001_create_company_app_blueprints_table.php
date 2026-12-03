<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('company_app_blueprints')) {
            Schema::create('company_app_blueprints', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('name');
                $table->string('tagline')->nullable();
                $table->text('description')->nullable();
                $table->string('default_dashboard_component', 120)->default('MovementControlTowerDashboard');
                $table->boolean('uses_legacy_car_carrier_ui')->default(false);
                $table->boolean('uses_fleet_management')->default(true);
                $table->json('navigation_schema')->nullable();
                $table->json('domain_vocabulary')->nullable();
                $table->json('enabled_movement_profile_codes')->nullable();
                $table->json('kpi_widgets')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('companies') && !Schema::hasColumn('companies', 'app_blueprint_code')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('app_blueprint_code', 64)->nullable()->default('APP_CAR_CARRIER')->index()->after('industry_profile');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'app_blueprint_code')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('app_blueprint_code');
            });
        }

        Schema::dropIfExists('company_app_blueprints');
    }
};
