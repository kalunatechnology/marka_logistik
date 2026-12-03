<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TraillerQuestion extends Model
{
    use HasFactory;

    protected $guarded = [
        "id",
    ];

    public function traillerTitleQuestion()
    {
        return $this->belongsTo(TraillerTitleQuestion::class, 'trailler_title_question_id', 'id');
    }

    public function trailerQuestionChoices()
    {
        return $this->hasMany(TraillerQuestionChoice::class, 'trailler_question_id', 'id');
    }

    public function trailerCheckQuestions()
    {
        return $this->hasMany(TrailerCheckQuestion::class, 'trailer_question_id', 'id');
    }
}
