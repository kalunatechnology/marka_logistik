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
        Schema::create('daily_cc_readinesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trailer_id')->constrained('trailers')->cascadeOnDelete();
            $table->foreignId('cc_readiness_id')->constrained('cc_readinesses')->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('updated_by')->constrained('users')->cascadeOnDelete();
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
        Schema::dropIfExists('daily_cc_readinesses');
    }
};
