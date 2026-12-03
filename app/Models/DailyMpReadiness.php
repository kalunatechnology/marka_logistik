<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyMpReadiness extends Model
{
    use HasFactory;

    protected $guarded = [];

    // belongsTo Driver
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    // belongsTo MpReadiness
    public function mpReadiness()
    {
        return $this->belongsTo(MpReadiness::class);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('company_driver', function ($builder) {
            if (\App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId()) {
                $builder->whereHas('driver');
            }
        });
    }
}
