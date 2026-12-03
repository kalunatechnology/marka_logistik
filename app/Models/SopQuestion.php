<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SopQuestion extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function sopQuestionParameters()
    {
        return $this->hasMany(SopQuestionParameter::class);
    }
}
