<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarType extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = [
        "id",
    ];

    public function car()
    {
        return $this->belongsTo(Car::class, 'car_id', 'id');
    }

    public function carUnits()
    {
        return $this->hasMany(CarUnit::class, 'car_id', 'id');
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($carType) {
            if ($carType->carUnits()->count() > 0) {
                abort(400, "This data has a relation with car units, can't delete.");
            }
        });
    }
}
