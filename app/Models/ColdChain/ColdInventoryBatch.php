<?php

namespace App\Models\ColdChain;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ColdInventoryBatch extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'qty_on_hand' => 'float',
        'qty_reserved' => 'float',
        'manufactured_at' => 'date',
        'expired_at' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function chamber(): BelongsTo
    {
        return $this->belongsTo(ColdChamber::class, 'cold_chamber_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ColdBatchAllocation::class);
    }

    public function getAvailableQtyAttribute(): float
    {
        return max(0.0, (float) ($this->qty_on_hand - $this->qty_reserved));
    }

    public function getDaysUntilExpirationAttribute(): int
    {
        if (!$this->expired_at) {
            return 9999;
        }
        return (int) now()->startOfDay()->diffInDays($this->expired_at->startOfDay(), false);
    }
}
