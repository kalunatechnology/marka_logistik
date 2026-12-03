<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CarUnit extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    public function carType()
    {
        return $this->belongsTo(CarType::class);
    }

    public function carColor()
    {
        return $this->belongsTo(CarColor::class);
    }

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }

    public function loadingDetail()
    {
        return $this->belongsTo(LoadingDetail::class);
    }

    // hasMany ke checkCarUnitEquipment
    public function checkCarUnitEquipment()
    {
        return $this->hasMany(CheckCarUnitEquipment::class);
    }

    public function deliveryCheckSideCarUnitPositions()
    {
        return $this->hasMany(DeliveryCheckSideCarUnitPosition::class);
    }

    // boot to order by unit_position
    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('unit_position', function ($builder) {
            $builder->orderBy('unit_position', 'asc');
        });

        // delete DeliveryCheckSideCarUnitPosition when CarUnit deleted
        static::deleting(function ($carUnit) {
            $carUnit->deliveryCheckSideCarUnitPositions()->forceDelete();
        });

        // delete CheckCarUnitEquipment when CarUnit deleted
        static::deleting(function ($carUnit) {
            $carUnit->checkCarUnitEquipment()->forceDelete();
        });
    }
}
