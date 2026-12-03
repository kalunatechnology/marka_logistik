<?php

namespace App\Models\ColdChain;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Movement\MovementOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColdBatchAllocation extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'allocated_qty' => 'float',
        'is_fefo_optimal' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MovementOrder::class, 'movement_order_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ColdInventoryBatch::class, 'cold_inventory_batch_id');
    }

    public function compartment(): BelongsTo
    {
        return $this->belongsTo(ReeferCompartment::class, 'reefer_compartment_id');
    }

    public function allocatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }
}
