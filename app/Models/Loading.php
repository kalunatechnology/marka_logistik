<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Loading extends Model
{

    use HasFactory, SoftDeletes, BelongsToCompany;
    protected $guarded = [];
    protected $with = ['loadingDetails'];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }

    public function loadingDetails()
    {
        return $this->hasMany(LoadingDetail::class, 'loading_id', 'id');
    }

    public function checkCarUnitEquipments()
    {
        return $this->morphMany(CheckCarUnitEquipment::class, 'checkable');
    }

    //  Deprecated
    public function deliveryCheckSopDriver()
    {
        return $this->morphOne(DeliveryCheckSopDriver::class, 'sop_driver');
    }

    //  Deprecated
    public function deliveryCheckSopAssistantDriver()
    {
        return $this->morphOne(DeliveryCheckSopAssistantDriver::class, 'sop_assistant_driver');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'pic_author', 'id');
    }

    public function coordinator()
    {
        return $this->belongsTo(User::class, 'pic_coordinator', 'id');
    }
    // This method is called when the model is booted
    // WARNING: Experimental feature

    protected static function booted()
    {
        static::deleting(function ($loading) {
            if ($loading->isForceDeleting()) {
                $loading->loadingDetails()->forceDelete();
            } else {
                $loading->loadingDetails()->delete();
            }
        });

        static::restoring(function ($loading) {
            $loading->loadingDetails()->withTrashed()->restore();
        });

        // delete polimorph relation
        static::deleting(function ($loading) {
            // Hapus loadingDetails terlebih dahulu
            $loading->loadingDetails()->delete(); // Pastikan ini dihapus sebelum loading dihapus
            // Hapus relasi lainnya
            $loading->checkCarUnitEquipments()->delete();
            $loading->deliveryCheckSopDriver()->delete();
            $loading->deliveryCheckSopAssistantDriver()->delete();
        });
    }

    public function getMorphClass()
    {
        return 'Loading';
    }
}
