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
        Schema::create('delivery_trailer_check_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_trailer_check_id');
            $table->foreign('delivery_trailer_check_id', 'dtcq_dtc_id_fk')->references('id')->on('delivery_trailer_checks')->cascadeOnDelete()->cascadeOnUpdate();

            $table->unsignedBigInteger('trailer_title_question_id');
            $table->foreign('trailer_title_question_id', 'dtcq_tq_id_fk')->references('id')->on('trailler_title_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->text('note')->nullable();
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
        Schema::dropIfExists('delivery_trailer_check_questions');
    }
};
