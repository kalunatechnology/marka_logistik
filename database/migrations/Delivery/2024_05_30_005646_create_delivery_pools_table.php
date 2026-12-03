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
        Schema::create('delivery_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('location_pool_id')->constrained('location_pools')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('pool_type', ['keberangkatan', 'pool', 'pool_after_loading', 'loading', 'unloading', 'pulang']);
            $table->integer('order')->default(1);
            $table->boolean('is_default')->default(false);
            $table->dateTime('checked_date')->nullable();
            $table->boolean('status_pool')->default(false);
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
        Schema::dropIfExists('delivery_pools');
    }
};
