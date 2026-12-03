<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use HasFactory, SoftDeletes, \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];
    protected $with = ['user'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeIsWorking($query, $isWorking = true)
    {
        return $query->where('is_active_work', $isWorking);
    }

    // hasMany DailyMpReadiness
    public function dailyMpReadiness()
    {
        return $this->hasMany(DailyMpReadiness::class, 'driver_id', 'id');
    }

    public function delivery()
    {
        return $this->hasMany(Delivery::class);
    }

    protected static function booted()
    {
        // Historical deliveries must remain intact when a driver is deactivated/soft-deleted.
    }
}
