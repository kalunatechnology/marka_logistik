<?php

namespace App\Models\Movement;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovementItem extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'planned_qty' => 'float',
        'dispatched_qty' => 'float',
        'received_good_qty' => 'float',
        'received_damaged_qty' => 'float',
        'shortage_qty' => 'float',
        'unit_cost' => 'float',
        'manufactured_at' => 'date',
        'expired_at' => 'date',
        'extra_attributes' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MovementOrder::class, 'movement_order_id');
    }
}
