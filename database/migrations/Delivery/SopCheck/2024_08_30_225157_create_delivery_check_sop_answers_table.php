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
        Schema::create('delivery_check_sop_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_check_sop_question_id');
            $table->foreign('delivery_check_sop_question_id', 'dcsop_q_id_fk')->references('id')->on('delivery_check_sop_questions')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('sop_parameter_id')->constrained('sop_parameters')->cascadeOnUpdate();
            $table->boolean('answer')->default(false);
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
        Schema::dropIfExists('delivery_check_sop_answers');
    }
};
