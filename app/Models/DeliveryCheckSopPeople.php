<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryCheckSopPeople extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function deliveryCheckSop()
    {
        return $this->belongsTo(DeliveryCheckSop::class);
    }

    public function deliveryCheckSopQuestions()
    {
        return $this->hasMany(DeliveryCheckSopQuestion::class);
    }
}
