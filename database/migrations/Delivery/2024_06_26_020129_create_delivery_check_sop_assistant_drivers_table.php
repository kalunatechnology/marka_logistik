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
        Schema::create('delivery_check_sop_assistant_drivers', function (Blueprint $table) {
            $table->id();
            $table->string('uniform_cleanliness_check');
            $table->string('dexterity_check');
            $table->string('loading_operation_sequence_check');
            $table->string('finger_print_check');
            $table->string('guide_driver_check');
            $table->morphs('sop_assistant_driver', 'sop_a_d');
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
        Schema::dropIfExists('delivery_check_sop_assistant_drivers');
    }
};
