<?php

use App\Models\TraillerQuestion;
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
        Schema::create('trailler_question_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trailler_question_id')->constrained('trailler_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('text');
            $table->boolean('value');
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
        Schema::dropIfExists('trailler_question_choices');
    }
};
