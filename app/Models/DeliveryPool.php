<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryPool extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];
    protected $with = ['locationPool'];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class, 'delivery_id', 'id');
    }

    public function locationPool()
    {
        return $this->belongsTo(LocationPool::class, 'location_pool_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function deliveryTrailerCheck()
    {
        return $this->hasOne(DeliveryTrailerCheck::class, 'delivery_pool_id', 'id');
    }

    public function deliveryCheckSideCarUnit()
    {
        return $this->hasOne(DeliveryCheckSideCarUnitPosition::class, 'delivery_pool_id', 'id');
    }

    public function deliveryCheckSop()
    {
        return $this->morphOne(DeliveryCheckSop::class, 'checkable');
    }

    public function logDeliveryOperatorPool()
    {
        return $this->hasOne(LogDeliveryOperatorPool::class, 'delivery_pool_id', 'id');
    }


    // make boot for change sort data by order field
    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('order', function ($builder) {
            $builder->orderBy('order', 'asc');
        });

        static::deleting(function ($deliveryPool) {
            $deliveryPool->deliveryTrailerCheck()->delete();
            $deliveryPool->deliveryCheckSideCarUnit()->delete();
            $deliveryPool->deliveryCheckSop()->delete();
            $deliveryPool->logDeliveryOperatorPool()->delete();
        });
    }

    public function getMorphClass()
    {
        return 'DeliveryPool';
    }
}
