<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code', 32)->unique();
                $table->string('industry_profile', 64)->default('CAR_CARRIER');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->json('enabled_modules')->nullable();
                $table->json('departments')->nullable();
                $table->json('divisions')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->index();
            }
            if (!Schema::hasColumn('users', 'is_company_admin')) {
                $table->boolean('is_company_admin')->default(false);
            }
            if (!Schema::hasColumn('users', 'department')) {
                $table->string('department')->nullable();
            }
            if (!Schema::hasColumn('users', 'division')) {
                $table->string('division')->nullable();
            }
            if (!Schema::hasColumn('users', 'allowed_modules')) {
                $table->json('allowed_modules')->nullable();
            }
        });

        foreach (['deliveries', 'trailers', 'drivers', 'location_pools'] as $tbl) {
            if (Schema::hasTable($tbl) && !Schema::hasColumn($tbl, 'company_id')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->unsignedBigInteger('company_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
