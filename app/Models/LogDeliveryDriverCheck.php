<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LogDeliveryDriverCheck extends Model
{
    use HasFactory;

    /**
     * Get the driverCheck that owns the LogDeliveryDriverCheck
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    protected $guarded = ['id'];
    public function driverCheck(): BelongsTo
    {
        return $this->belongsTo(DeliveryDriverCheck::class, 'driver_check_id', 'id');
    }

    public function assistantDriverCheck(): BelongsTo
    {
        return $this->belongsTo(DeliveryDriverCheck::class, 'assistant_driver_check_id', 'id');
    }

    /**
     * Get the delivery associated with the LogDeliveryDriverCheck
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class, 'log_delivery_driver_check_id', 'id');
    }
}
