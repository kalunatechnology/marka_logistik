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
        Schema::create('delivery_trailer_check_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_trailer_check_question_id');
            $table->unsignedBigInteger('trailer_question_id');
            $table->unsignedBigInteger('trailer_question_choice_id');

            $table->foreign('delivery_trailer_check_question_id', 'dtca_dtcq_id_fk')->references('id')->on('delivery_trailer_check_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('trailer_question_id', 'dtca_tq_id_fk')->references('id')->on('trailler_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('trailer_question_choice_id', name: 'dtca_tqc_id_fk')->references('id')->on('trailler_question_choices')->cascadeOnDelete()->cascadeOnUpdate();

            $table->string('image_1_path')->nullable();
            $table->string('image_2_path')->nullable();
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
        Schema::dropIfExists('delivery_trailer_check_answers');
    }
};
