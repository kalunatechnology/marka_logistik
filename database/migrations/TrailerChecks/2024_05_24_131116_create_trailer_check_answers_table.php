<?php

use App\Models\TrailerCheckQuestion;
use App\Models\TraillerQuestion;
use App\Models\TraillerQuestionChoice;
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
        Schema::create('trailer_check_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trailer_check_question_id')->constrained('trailer_check_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('trailer_question_id')->constrained('trailler_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('trailer_question_choice_id')->constrained('trailler_question_choices')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('image_path')->nullable();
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
        Schema::dropIfExists('trailer_check_answers');
    }
};
