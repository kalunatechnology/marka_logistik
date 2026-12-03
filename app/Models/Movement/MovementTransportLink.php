<?php

namespace App\Models\Movement;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Delivery;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovementTransportLink extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MovementOrder::class, 'movement_order_id');
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id');
    }
}
