<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SopQuestionParameter extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function sopQuestion()
    {
        return $this->belongsTo(SopQuestion::class);
    }

    public function sopParameter()
    {
        return $this->belongsTo(SopParameter::class);
    }
}
