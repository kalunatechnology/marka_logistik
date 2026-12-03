<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * This migration from helper generate questions and parameters for SOP Driver
     * 
     * @return void
     */
    public function up()
    {
        Schema::create('sop_question_parameters', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['driver', 'assistant']);
            $table->foreignId('sop_question_id')->constrained('sop_questions')->cascadeOnUpdate(); // cannot delete if there is a record
            $table->foreignId('sop_parameter_id')->constrained('sop_parameters')->cascadeOnUpdate(); // cannot delete if there is a record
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
        Schema::dropIfExists('sop_question_parameters');
    }
};
