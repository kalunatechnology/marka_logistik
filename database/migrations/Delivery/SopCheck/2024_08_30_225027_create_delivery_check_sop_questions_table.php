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
        Schema::create('delivery_check_sop_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_check_sop_people_id');
            $table->foreign('delivery_check_sop_people_id', 'dcsop_p_id_fk')->references('id')->on('delivery_check_sop_people')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('sop_question_id')->constrained('sop_questions')->cascadeOnUpdate();
            $table->boolean('status');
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
        Schema::dropIfExists('delivery_check_sop_questions');
    }
};
