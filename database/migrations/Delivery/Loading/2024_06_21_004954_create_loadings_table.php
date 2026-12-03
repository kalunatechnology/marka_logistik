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
        Schema::create('loadings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pic_author')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->foreignId('pic_coordinator')->nullable()->references('id')->on('users')->nullOnDelete();
            $table->foreignId('delivery_id')->references('id')->on('deliveries')->cascadeOnDelete();
            $table->dateTime('loading_in');
            $table->dateTime('loading_out');
            $table->dateTime('nvdc_time')->nullable();
            $table->string('vendor')->nullable();

            $table->boolean('is_finished')->default(false);
            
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
        Schema::dropIfExists('loadings');
    }
};
