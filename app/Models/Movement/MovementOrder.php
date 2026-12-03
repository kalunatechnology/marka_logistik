<?php

namespace App\Models\Movement;

use App\Models\Concerns\BelongsToCompany;
use App\Models\LocationPool;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MovementOrder extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'planned_dispatch_at' => 'datetime',
        'planned_arrival_at' => 'datetime',
        'actual_dispatch_at' => 'datetime',
        'actual_arrival_at' => 'datetime',
        'completed_at' => 'datetime',
        'domain_attributes' => 'array',
        'route_stops' => 'array',
        'route_geometry' => 'array',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(MovementProfile::class, 'movement_profile_id');
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'destination_location_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function currentCustodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_custodian_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MovementItem::class, 'movement_order_id');
    }

    public function transportLinks(): HasMany
    {
        return $this->hasMany(MovementTransportLink::class, 'movement_order_id')->orderBy('leg_sequence');
    }

    public function custodyLogs(): HasMany
    {
        return $this->hasMany(MovementCustodyLog::class, 'movement_order_id')->orderByDesc('handed_over_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MovementDocument::class, 'movement_order_id')->orderByDesc('created_at');
    }

    public function telemetryLogs(): HasMany
    {
        return $this->hasMany(MovementTelemetryLog::class, 'movement_order_id')->orderByDesc('recorded_at');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(MovementException::class, 'movement_order_id')->orderByDesc('created_at');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'movement_order_id')->orderByDesc('occurred_at');
    }

    public function outboxEvents(): HasMany
    {
        return $this->hasMany(MovementOutboxEvent::class, 'movement_order_id')->orderByDesc('created_at');
    }

    public function ocrSettlement(): HasOne
    {
        return $this->hasOne(MovementOcrSettlement::class, 'movement_order_id');
    }

    public function coldChainShipment(): HasOne
    {
        return $this->hasOne(ColdChainShipment::class, 'movement_order_id');
    }

    public function coldBatchAllocations(): HasMany
    {
        return $this->hasMany(\App\Models\ColdChain\ColdBatchAllocation::class, 'movement_order_id');
    }
}
