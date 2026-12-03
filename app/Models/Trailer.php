<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trailer extends Model
{
    use HasFactory, SoftDeletes, \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];

    public function scopeIsWorking($query, $isWorking = true)
    {
        return $query->where('is_working', $isWorking);
    }

    public function scopeIsActive($query,$isActive = true)
    {
        return $query->where('is_active', $isActive);
    }

    public function checks()
    {
        return $this->hasMany(TrailerCheck::class);
    }

    // hasMany DailyCcReadiness
    public function dailyCcReadiness()
    {
        return $this->hasMany(DailyCcReadiness::class, 'trailer_id', 'id');
    }

    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class, 'vehicle_type_id', 'id');
    }

    public function delivery()
    {
        return $this->hasMany(Delivery::class);
    }

    public function compartments()
    {
        return $this->hasMany(\App\Models\ColdChain\ReeferCompartment::class, 'trailer_id');
    }

    protected static function booted()
    {
        // Historical deliveries must remain intact when a trailer is deactivated/soft-deleted.
    }
}
