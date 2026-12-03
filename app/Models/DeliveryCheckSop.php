<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryCheckSop extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function checkable()
    {
        return $this->morphTo();
    }

    public function deliveryCheckSopPeople()
    {
        return $this->hasMany(DeliveryCheckSopPeople::class);
    }
}
