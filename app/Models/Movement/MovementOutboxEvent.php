<?php

namespace App\Models\Movement;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovementOutboxEvent extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'dispatched_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MovementOrder::class, 'movement_order_id');
    }
}
