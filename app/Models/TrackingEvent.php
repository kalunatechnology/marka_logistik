<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Movement\MovementOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id');
    }

    public function movementOrder(): BelongsTo
    {
        return $this->belongsTo(MovementOrder::class, 'movement_order_id');
    }

    public function loadingDetail(): BelongsTo
    {
        return $this->belongsTo(LoadingDetail::class, 'loading_detail_id');
    }

    public function deliveryPool(): BelongsTo
    {
        return $this->belongsTo(DeliveryPool::class, 'delivery_pool_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

