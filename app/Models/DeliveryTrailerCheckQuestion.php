<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryTrailerCheckQuestion extends Model
{
    use HasFactory;

    protected $guarded = [
        "id",
    ];

    protected $with = ['deliveryTrailerCheckAnswer'];

    public function deliveryTrailerCheck()
    {
        return $this->belongsTo(DeliveryTrailerCheck::class, 'delivery_trailer_check_id', 'id');
    }

    public function trailerTitleQuestion()
    {
        return $this->belongsTo(TraillerTitleQuestion::class, 'trailer_title_question_id', 'id');
    }

    public function deliveryTrailerCheckAnswer()
    {
        return $this->hasMany(DeliveryTrailerCheckAnswer::class, 'delivery_trailer_check_question_id', 'id');
    }
}
