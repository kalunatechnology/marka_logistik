<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected $guarded = ['id'];

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'destination_location_id');
    }

    public function tripLegs(): HasMany
    {
        return $this->hasMany(ShipmentTripLeg::class, 'shipment_id')->orderBy('leg_sequence');
    }
}
