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
        Schema::create('delivery_check_side_car_unit_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('delivery_pool_id')->constrained('delivery_pools')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('car_unit_id')->constrained('car_units')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('checked_by')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->boolean('status')->default(false);
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('image_1_path')->nullable();
            $table->string('image_2_path')->nullable();

            $table->softDeletes();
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
        Schema::dropIfExists('delivery_check_side_car_unit_positions');
    }
};
