<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Delivery extends Model
{
    use HasFactory, SoftDeletes, \App\Models\Concerns\BelongsToCompany;

    protected $guarded = ['id'];
    protected $with = ['driver', 'assistantDriver', 'trailer', 'logDriverCheck', 'deliveryPools', 'destinationLoading', 'destinationUnloading', 'createdBy'];

    public function scopeAssigned($query)
    {
        return $query->where('status', 'assigned');
    }

    public function scopeOTW($query)
    {
        return $query->where('status', 'on_the_way');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Get the driver that owns the Delivery
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_id', 'id')->withTrashed();
    }

    public function assistantDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'assistant_driver_id', 'id')->withTrashed();
    }
    /**
     * Get the trailer that owns the Delivery
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function trailer(): BelongsTo
    {
        return $this->belongsTo(Trailer::class, 'trailer_id', 'id')->withTrashed();
    }

    /**
     * Get the logDriverCheck that owns the Delivery
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function logDriverCheck(): BelongsTo
    {
        return $this->belongsTo(LogDeliveryDriverCheck::class, 'log_delivery_driver_check_id', 'id');
    }

    public function logTrailerCheck(): BelongsTo
    {
        return $this->belongsTo(TrailerCheck::class, 'log_trailer_check_id', 'id');
    }

    // hasMany pools
    public function deliveryPools()
    {
        return $this->hasMany(DeliveryPool::class, 'delivery_id', 'id');
    }

    public function deliveryTrailerCheck()
    {
        return $this->hasMany(DeliveryTrailerCheck::class, 'delivery_id', 'id');
    }

    // has many on carunit
    public function carUnits()
    {
        return $this->hasMany(CarUnit::class, 'delivery_id', 'id');
    }

    // one to one on loading
    public function loading()
    {
        return $this->hasOne(Loading::class, 'delivery_id', 'id');
    }

    public function destinationLoading()
    {
        return $this->belongsTo(LocationPool::class, 'destionation_loading_id', 'id');
    }

    public function destinationUnloading()
    {
        return $this->belongsTo(LocationPool::class, 'destionation_unloading_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function routeTemplate()
    {
        return $this->belongsTo(RouteTemplate::class, 'route_template_id', 'id');
    }

    public function trackingEvents()
    {
        return $this->hasMany(TrackingEvent::class, 'delivery_id', 'id')->orderBy('occurred_at');
    }

    public function locationLogs()
    {
        return $this->hasMany(VehicleLocationLog::class, 'delivery_id', 'id')->orderBy('recorded_at');
    }

    public function assetLogs()
    {
        return $this->hasMany(DeliveryAssetLog::class, 'delivery_id', 'id')->orderBy('assigned_at');
    }

    public function loadings()
    {
        return $this->hasMany(Loading::class, 'delivery_id', 'id');
    }

    public function operationProfile(): BelongsTo
    {
        return $this->belongsTo(OperationProfile::class, 'operation_profile_code', 'code');
    }

    public function shipmentTripLegs()
    {
        return $this->hasMany(ShipmentTripLeg::class, 'delivery_id', 'id');
    }

    // boot to delete where relation with this model
    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($delivery) {
            $delivery->loading()->delete(); // Hapus loading terkait
            $delivery->deliveryTrailerCheck()->delete(); // Hapus trailer check terkait
            $delivery->carUnits()->delete(); // Hapus car units terkait
            $delivery->deliveryPools()->delete(); // Hapus delivery pools terkait
        });
    }
}
