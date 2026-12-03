<?php

namespace App\Models\Movement;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColdChainShipment extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'min_temp_c' => 'decimal:2',
        'max_temp_c' => 'decimal:2',
        'pre_cooling_passed' => 'boolean',
        'pre_cooling_temp_c' => 'decimal:2',
        'pre_cooling_verified_at' => 'datetime',
        'delivery_temp_c' => 'decimal:2',
        'seal_intact' => 'boolean',
        'mkt_celsius' => 'decimal:2',
        'max_excursion_budget_min' => 'integer',
        'cumulative_excursion_min' => 'float',
        'degree_minutes_exposure' => 'float',
        'thermal_risk_score' => 'integer',
        'public_audit_expires_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MovementOrder::class, 'movement_order_id');
    }

    public function legs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\ColdChain\ColdShipmentLeg::class, 'cold_chain_shipment_id')->orderBy('leg_sequence');
    }

    public function capaDispositions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\ColdChain\ColdCapaDisposition::class, 'cold_chain_shipment_id')->latest('decided_at');
    }
}
