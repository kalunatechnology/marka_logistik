<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryCheckSideCarUnitPosition extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public function deliveryPool()
    {
        return $this->belongsTo(DeliveryPool::class, 'delivery_pool_id');
    }

    public function unit()
    {
        return $this->belongsTo(CarUnit::class, 'car_unit_id');
    }

    public function answers()
    {
        return $this->hasMany(DeliveryCheckSideCarUnitPositionAnswer::class, 'delivery_check_side_car_unit_position_id');
    }
}
