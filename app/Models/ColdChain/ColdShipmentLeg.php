<?php

namespace App\Models\ColdChain;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Movement\ColdChainShipment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColdShipmentLeg extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'leg_sequence' => 'integer',
        'handoff_start_at' => 'datetime',
        'handoff_end_at' => 'datetime',
        'thermal_exposure_min' => 'float',
        'handoff_temp_c' => 'float',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(ColdChainShipment::class, 'cold_chain_shipment_id');
    }

    public function compartment(): BelongsTo
    {
        return $this->belongsTo(ReeferCompartment::class, 'reefer_compartment_id');
    }

    public function targetChamber(): BelongsTo
    {
        return $this->belongsTo(ColdChamber::class, 'target_chamber_id');
    }
}
