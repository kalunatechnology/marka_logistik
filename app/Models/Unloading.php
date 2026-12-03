<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unloading extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    public function author()
    {
        return $this->belongsTo(User::class, 'pic_author', 'id');
    }

    public function coordinator()
    {
        return $this->belongsTo(User::class, 'pic_coordinator', 'id');
    }

    public function unloadingCheckSopDriver()
    {
        return $this->morphOne(DeliveryCheckSopDriver::class, 'sop_driver');
    }

    public function unloadingCheckSopAssistantDriver()
    {
        return $this->morphOne(DeliveryCheckSopAssistantDriver::class, 'sop_assistant_driver');
    }

    public function checkCarUnitEquipments()
    {
        return $this->morphMany(CheckCarUnitEquipment::class, 'checkable');
    }

    public function getMorphClass()
    {
        return 'Unloading';
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($unloading) {
            $unloading->checkCarUnitEquipments()->delete();

            $unloading->unloadingCheckSopDriver()->delete();
            $unloading->unloadingCheckSopAssistantDriver()->delete();
        });
    }
}
