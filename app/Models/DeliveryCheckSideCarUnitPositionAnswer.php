<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryCheckSideCarUnitPositionAnswer extends Model
{
    use HasFactory;

    protected $with = ['checkSideCarUnits', 'checkSideCarUnitIndicators'];

    protected $guarded = ['id'];


    public function checkSideCarUnits()
    {
        return $this->belongsTo(CheckSideCarUnit::class, 'check_side_car_unit_id');
    }

    public function checkSideCarUnitIndicators()
    {
        return $this->belongsTo(CheckSideCarUnitIndicator::class, 'check_side_car_unit_indicator_id');
    }
}
