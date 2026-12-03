<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckCarUnitEquipment extends Model
{
    use HasFactory;
    protected $guarded = [
        'id'
    ];

    protected $with = ['carUnitEquipment'];

    public function checkable()
    {
        return $this->morphTo();
    }

    public function carUnitEquipment()
    {
        return $this->belongsTo(CarUnitEquipment::class);
    }

    // belongsTo CarUnit
    public function carUnit()
    {
        return $this->belongsTo(CarUnit::class);
    }


    // get data where checkable_type = Loading
    public function scopeLoadingDetail($query)
    {
        return $query->where('checkable_type', 'LoadingDetail');
    }

    // get data where checkable_type = Unloading
    public function scopeUnloading($query)
    {
        return $query->where('checkable_type', 'Unloading');
    }
}
