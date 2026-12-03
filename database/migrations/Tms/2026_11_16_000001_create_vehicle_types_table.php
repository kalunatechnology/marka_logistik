<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('cargo_mode')->default('vehicle_unit'); // vehicle_unit, general_cargo, container, liquid
            $table->unsignedInteger('max_unit_capacity')->default(6);
            $table->decimal('max_weight_kg', 12, 2)->default(0);
            $table->decimal('max_volume_cbm', 10, 2)->default(0);
            $table->boolean('requires_assistant')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('vehicle_types');
    }
};

