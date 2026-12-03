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
        Schema::create('car_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->references('id')->on('deliveries')->cascadeOnDelete();
            $table->foreignId('loading_detail_id')->nullable()->constrained('loading_details')->nullOnDelete();
            $table->string('code')->unique();
            $table->foreignId('car_id')->constrained('cars')->cascadeOnDelete();
            $table->foreignId('car_type_id')->nullable()->constrained('car_types')->cascadeOnDelete();
            $table->foreignId('car_color_id')->constrained('car_colors')->cascadeOnDelete();
            $table->string('chassis_number');
            $table->integer('unit_position')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->boolean('is_unloaded')->default(false);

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
        Schema::dropIfExists('car_units');
    }
};
