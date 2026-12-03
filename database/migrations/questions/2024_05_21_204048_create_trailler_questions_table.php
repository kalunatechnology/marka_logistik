<?php

use App\Models\TraillerTitleQuestion;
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
        Schema::create('trailler_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trailler_title_question_id')->constrained('trailler_title_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('question');
            $table->string('field_name');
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
        Schema::dropIfExists('trailler_questions');
    }
};
