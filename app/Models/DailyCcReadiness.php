<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyCcReadiness extends Model
{
    use HasFactory;

    protected $guarded = [];

    // belongsTo Trailer
    public function trailer()
    {
        return $this->belongsTo(Trailer::class);
    }

    // belongsTo CcReadiness
    public function ccReadiness()
    {
        return $this->belongsTo(CcReadiness::class);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('company_trailer', function ($builder) {
            if (\App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId()) {
                $builder->whereHas('trailer');
            }
        });
    }
}
