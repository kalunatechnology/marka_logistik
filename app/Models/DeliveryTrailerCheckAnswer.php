<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryTrailerCheckAnswer extends Model
{
    use HasFactory;

    protected $guarded = [
        "id",
    ];

    protected $with = ['trailerQuestionChoice', 'trailerQuestion'];

    public function deliveryTrailerCheckQuestion()
    {
        return $this->belongsTo(DeliveryTrailerCheckQuestion::class, 'delivery_trailer_check_question_id', 'id');
    }

    public function trailerQuestion()
    {
        return $this->belongsTo(TraillerQuestion::class, 'trailer_question_id', 'id');
    }

    public function trailerQuestionChoice()
    {
        return $this->belongsTo(TraillerQuestionChoice::class, 'trailer_question_choice_id', 'id');
    }
}
