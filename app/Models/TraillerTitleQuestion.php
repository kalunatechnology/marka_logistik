<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TraillerTitleQuestion extends Model
{
    use HasFactory;

    protected $guarded = [
        "id",
    ];

    public function traillerQuestions()
    {
        return $this->hasMany(TraillerQuestion::class, 'trailler_title_question_id', 'id');
    }
}
