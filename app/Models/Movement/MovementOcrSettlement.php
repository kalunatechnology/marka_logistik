<?php

namespace App\Models\Movement;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovementOcrSettlement extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'voucher_allowance_idr' => 'decimal:2',
        'actual_fuel_idr' => 'decimal:2',
        'actual_toll_idr' => 'decimal:2',
        'actual_other_idr' => 'decimal:2',
        'demurrage_detention_idr' => 'decimal:2',
        'total_actual_cost_idr' => 'decimal:2',
        'cashier_verified_at' => 'datetime',
        'ar_approved_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MovementOrder::class, 'movement_order_id');
    }
}
