<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarColor extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = [
        "id",
    ];

    public function car()
    {
        return $this->belongsTo(Car::class, 'car_id', 'id');
    }

    public function carType()
    {
        return $this->belongsTo(CarType::class, 'car_type_id', 'id');
    }

    public function carUnits()
    {
        return $this->hasMany(CarUnit::class, 'car_id', 'id');
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($carColor) {
            if ($carColor->carUnits()->count() > 0) {
                abort(400, "This data has a relation with car units, can't delete.");
            }
        });
    }
}
