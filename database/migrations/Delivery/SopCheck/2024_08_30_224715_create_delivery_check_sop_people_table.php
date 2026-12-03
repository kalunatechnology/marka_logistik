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
        Schema::create('delivery_check_sop_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_check_sop_id')->constrained('delivery_check_sops')->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('type', ['driver', 'assistant']);
            $table->foreignId('driver_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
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
        Schema::dropIfExists('delivery_check_sop_people');
    }
};
