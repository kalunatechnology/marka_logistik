<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryCheckSopQuestion extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $with = ['sopQuestion'];

    public function sopQuestion()
    {
        return $this->belongsTo(SopQuestion::class);
    }

    public function deliveryCheckSopAnswers()
    {
        return $this->hasMany(DeliveryCheckSopAnswer::class);
    }
}
