<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TraillerQuestionChoice extends Model
{
    use HasFactory;
    protected $guarded = [
        "id",
    ];

    public function traillerQuestion()
    {
        return $this->belongsTo(TraillerQuestion::class, 'trailler_question_id', 'id');
    }
}
