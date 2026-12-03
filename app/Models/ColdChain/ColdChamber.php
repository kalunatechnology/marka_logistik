<?php

namespace App\Models\ColdChain;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use App\Models\LocationPool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ColdChamber extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'target_min_c' => 'float',
        'target_max_c' => 'float',
        'capacity_pallets' => 'integer',
        'occupied_pallets' => 'integer',
        'current_temp_c' => 'float',
        'current_humidity_pct' => 'float',
        'last_ping_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function locationPool(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'location_pool_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'location_pool_id');
    }

    public function inventoryBatches(): HasMany
    {
        return $this->hasMany(ColdInventoryBatch::class);
    }
}
