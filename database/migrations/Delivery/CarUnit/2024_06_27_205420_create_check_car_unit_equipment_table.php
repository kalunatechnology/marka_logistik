<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('check_car_unit_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('car_unit_equipment_id')->references('id')->on('car_unit_equipment')->constrained()->cascadeOnDelete();
            $table->morphs('checkable');
            $table->boolean('answer');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('check_car_unit_equipment');
    }
};
