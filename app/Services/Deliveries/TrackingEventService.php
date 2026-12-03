<?php

namespace App\Services\Deliveries;

use App\Models\DeliveryStatusHistory;
use App\Models\TrackingEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class TrackingEventService
{
    public static function record(
        int $deliveryId,
        string $eventCode,
        string $title,
        ?string $description = null,
        ?int $deliveryPoolId = null,
        ?int $loadingDetailId = null,
        ?string $latitude = null,
        ?string $longitude = null,
        array $metadata = [],
        ?int $actorId = null
    ): TrackingEvent {
        return TrackingEvent::create([
            'delivery_id' => $deliveryId,
            'loading_detail_id' => $loadingDetailId,
            'delivery_pool_id' => $deliveryPoolId,
            'event_code' => $eventCode,
            'title' => $title,
            'description' => $description,
            'actor_id' => $actorId ?? Auth::id(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'metadata' => !empty($metadata) ? $metadata : null,
            'occurred_at' => Carbon::now(),
        ]);
    }

    public static function recordForMovement(
        int $movementOrderId,
        string $eventCode,
        string $title,
        ?string $description = null,
        string $epcisEventType = 'OBJECT',
        ?string $custodianName = null,
        ?string $locationLabel = null,
        ?string $latitude = null,
        ?string $longitude = null,
        array $metadata = [],
        ?int $actorId = null
    ): TrackingEvent {
        return TrackingEvent::create([
            'delivery_id' => null,
            'movement_order_id' => $movementOrderId,
            'event_code' => $eventCode,
            'epcis_event_type' => $epcisEventType,
            'title' => $title,
            'description' => $description,
            'actor_id' => $actorId ?? Auth::id(),
            'custodian_name' => $custodianName,
            'location_label' => $locationLabel,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'metadata' => !empty($metadata) ? $metadata : null,
            'occurred_at' => Carbon::now(),
        ]);
    }

    public static function recordStatusHistory(
        string $trackableType,
        int $trackableId,
        ?string $fromStatus,
        string $toStatus,
        ?int $locationPoolId = null,
        ?string $reason = null,
        ?int $changedBy = null
    ): DeliveryStatusHistory {
        return DeliveryStatusHistory::create([
            'trackable_type' => $trackableType,
            'trackable_id' => $trackableId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $changedBy ?? Auth::id(),
            'location_pool_id' => $locationPoolId,
            'reason' => $reason,
            'created_at' => Carbon::now(),
        ]);
    }
}

