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
        Schema::create('loading_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loading_id')->references('id')->on('loadings')->cascadeOnDelete();
            $table->string('travel_letter_number')->unique();
            $table->string('qr_code_path')->nullable();

            // If the data in the delivery_pools table is deleted and 
            // the data is still connected to the data in this table then delivery_pools cannot be deleted
            $table->foreignId('destination_unloading_id')->references('id')->on('delivery_pools');
            $table->dateTime('estimation_to_unloading');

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
        Schema::dropIfExists('loading_details');
    }
};
