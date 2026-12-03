<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrailerCheckQuestion extends Model
{
    use HasFactory;
    protected $guarded = [
        "id",
    ];

    protected $with = ['trailerCheckAnswers'];

    public function trailerCheck()
    {
        return $this->belongsTo(TrailerCheck::class);
    }

    public function trailerTitleQuestion()
    {
        return $this->belongsTo(TraillerTitleQuestion::class, 'trailer_title_question_id', 'id');
    }

    public function trailerCheckAnswers(){
        return $this->hasMany(TrailerCheckAnswer::class);
    }
}
