<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = [
        "id",
    ];

    // hasmany
    public function carColors()
    {
        return $this->hasMany(CarColor::class, 'car_id', 'id');
    }

    public function carTypes()
    {
        return $this->hasMany(CarType::class, 'car_id', 'id');
    }

    public function carUnits()
    {
        return $this->hasMany(CarUnit::class, 'car_id', 'id');
    }

    // boot for check this model has been relation with another model
    // if true, then can't delete this data and return error message like "this data has been relation with another data, can't delete"
    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($car) {
            if ($car->carColors()->count() > 0) {
                abort(400, "This data has a relation with car colors, can't delete.");
            }
            if ($car->carTypes()->count() > 0) {
                abort(400, "This data has a relation with car types, can't delete.");
            }
            if ($car->carUnits()->count() > 0) {
                abort(400, "This data has a relation with car units, can't delete.");
            }
        });
    }
}
