<?php

use App\Models\TrailerCheck;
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
        Schema::create('trailer_check_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trailer_check_id')->constrained('trailer_checks')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('trailer_title_question_id')->constrained('trailler_title_questions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('note')->nullable();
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
        Schema::dropIfExists('trailer_check_questions');
    }
};
