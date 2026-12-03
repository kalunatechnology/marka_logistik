<?php

namespace App\Models\ColdChain;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Trailer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReeferCompartment extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'min_temp_c' => 'float',
        'max_temp_c' => 'float',
        'max_weight_kg' => 'float',
        'max_pallets' => 'integer',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function trailer(): BelongsTo
    {
        return $this->belongsTo(Trailer::class);
    }

    public function sensor(): BelongsTo
    {
        return $this->belongsTo(ColdIoTSensor::class, 'sensor_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ColdBatchAllocation::class);
    }
}
