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
        Schema::create('log_delivery_operator_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_pool_id')->constrained('delivery_pools')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('image');
            $table->foreignId('operator_id')->nullable()->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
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
        Schema::dropIfExists('log_delivery_operator_pools');
    }
};
