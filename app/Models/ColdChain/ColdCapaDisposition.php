<?php

namespace App\Models\ColdChain;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementException;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColdCapaDisposition extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'disposed_qty' => 'float',
        'decided_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function coldChainShipment(): BelongsTo
    {
        return $this->belongsTo(ColdChainShipment::class, 'cold_chain_shipment_id');
    }

    public function recallCampaign(): BelongsTo
    {
        return $this->belongsTo(ColdRecallCampaign::class, 'cold_recall_campaign_id');
    }

    public function exception(): BelongsTo
    {
        return $this->belongsTo(MovementException::class, 'movement_exception_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
