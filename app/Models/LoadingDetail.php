<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoadingDetail extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected $guarded = [];
    protected $table = 'loading_details';
    protected $with = ['carUnits'];

    // belongsto Loading
    public function loading()
    {
        return $this->belongsTo(Loading::class);
    }

    public function checkCarUnitEquipments()
    {
        return $this->morphMany(CheckCarUnitEquipment::class, 'checkable');
    }

    // hasMany ke carUnits
    public function carUnits()
    {
        return $this->hasMany(CarUnit::class);
    }

    public function unloading()
    {
        return $this->hasOne(Unloading::class);
    }

    public function destinationUnloading()
    {
        return $this->belongsTo(DeliveryPool::class, 'destination_unloading_id', 'id');
    }

    public function getMorphClass()
    {
        return 'LoadingDetail';
    }

    // boot function delete relations data
    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($loadingDetail) {
            $loadingDetail->unloading()->delete();
            // Pastikan untuk menghapus relasi yang merujuk ke loadingDetail
            // if ($loadingDetail->destinationUnloading) {
            //     $loadingDetail->destinationUnloading->deliveryCheckSop()->delete();
            //     $loadingDetail->destinationUnloading->delete();
            // }
            $loadingDetail->checkCarUnitEquipments()->delete();
        });
    }
}
