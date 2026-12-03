<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('customer_code', 64)->unique();
                $table->string('name', 150);
                $table->string('contact_person', 100);
                $table->string('phone', 50);
                $table->string('email', 100)->nullable();
                $table->string('city', 100);
                $table->text('address');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cargos')) {
            Schema::create('cargos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('cargo_code', 64)->unique();
                $table->string('name', 100);
                $table->string('category', 100);
                $table->string('handling_type', 150);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cargos');
        Schema::dropIfExists('customers');
    }
};
