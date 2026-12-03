<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrailerCheck extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = [
        "id",
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function trailer()
    {
        return $this->belongsTo(Trailer::class, 'trailer_id', 'id');
    }

    public function trailerCheckQuestions()
    {
        return $this->hasMany(TrailerCheckQuestion::class, 'trailer_check_id', 'id');
    }

    public function delivery()
    {
        return $this->belongsTo(Delivery::class, 'log_trailer_check_id', 'id');
    }
}
