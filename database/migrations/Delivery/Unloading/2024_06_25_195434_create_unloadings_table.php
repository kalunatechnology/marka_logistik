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
        Schema::create('unloadings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loading_detail_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pic_author')->references('id')->on('users')->cascadeOnDelete();
            $table->foreignId('pic_coordinator')->references('id')->on('users')->cascadeOnDelete();
            $table->dateTime('nvdc_time');
            $table->dateTime('unloading_in');
            $table->dateTime('unloading_out');
            $table->string('status')->nullable();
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
        Schema::dropIfExists('unloadings');
    }
};
