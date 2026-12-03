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
        Schema::create('delivery_check_sop_drivers', function (Blueprint $table) {
            $table->id();
            $table->string('uniform_cleanliness_check');
            $table->string('dexterity_check');
            $table->string('matched_path_check');
            $table->string('floor_mat_check');
            $table->string('finger_print_check');
            $table->morphs('sop_driver');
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
        Schema::dropIfExists('delivery_check_sop_drivers');
    }
};
