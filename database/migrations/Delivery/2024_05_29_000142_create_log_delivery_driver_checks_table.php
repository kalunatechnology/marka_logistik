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
        Schema::create('log_delivery_driver_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_check_id')->nullable()->constrained('delivery_driver_checks')->onDelete('cascade');
            $table->foreignId('assistant_driver_check_id')->nullable()->constrained('delivery_driver_checks')->onDelete('cascade');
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
        Schema::dropIfExists('log_delivery_driver_checks');
    }
};
