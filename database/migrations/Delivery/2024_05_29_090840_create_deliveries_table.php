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
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_number')->nullable();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('assistant_driver_id')->constrained('drivers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('trailer_id')->constrained('trailers')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('log_delivery_driver_check_id')->nullable()->constrained('log_delivery_driver_checks')->nullOnDelete();
            $table->foreignId('log_trailer_check_id')->nullable()->constrained('trailer_checks')->nullOnDelete();
            $table->foreignId('destionation_loading_id')->constrained('location_pools')->cascadeOnUpdate()->cascadeOnDelete();
            $table->dateTime('estimation_to_loading');
            $table->foreignId('destionation_unloading_id')->nullable()->constrained('location_pools')->cascadeOnUpdate()->cascadeOnDelete();
            $table->boolean('is_mutliple_unloading')->default(false);
            $table->dateTime('delivery_date');
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->enum('status', ['assigned', 'checked', 'on_the_way', 'completed']);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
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
        Schema::dropIfExists('deliveries');
    }
};
