<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeliveryDriverCheck extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * Get the driver that owns the DeliveryDriverCheck
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_id', 'id');
    }

    /**
     * Get the logDelivery associated with the DeliveryDriverCheck
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function logDeliveryDriver(): HasOne
    {
        return $this->hasOne(LogDeliveryDriverCheck::class, 'driver_check_id', 'id');
    }

    public function logDeliveryAssistant(): HasOne
    {
        return $this->hasOne(LogDeliveryDriverCheck::class, 'assistant_driver_check_id', 'id');
    }

    protected static function booted(): void
    {
        static::addGlobalScope('company_driver_check', function ($builder) {
            if (\App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId()) {
                $builder->whereHas('driver');
            }
        });
    }
}
