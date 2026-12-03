<?php

namespace App\Services\Deliveries\Unloading;

use App\Models\Delivery;
use App\Models\DeliveryPool;
use App\Models\LoadingDetail;
use App\Models\ShipmentTripLeg;
use App\Services\Deliveries\TrackingEventService;

class HubCrossDockService
{
    public function handoverAtHub(Delivery $delivery, LoadingDetail $loadingDetail, DeliveryPool $hubPool, ?string $note = null): LoadingDetail
    {
        $prevStatus = $loadingDetail->shipment_status;
        $loadingDetail->update([
            'shipment_status' => 'at_hub',
            'is_finished' => false,
        ]);

        ShipmentTripLeg::where('delivery_id', $delivery->id)
            ->update(['leg_status' => 'completed_at_hub']);

        TrackingEventService::record(
            $delivery->id,
            'HUB_CROSS_DOCK',
            'Transit / Cross-Dock di Hub',
            $note ?? ('Muatan ' . $loadingDetail->travel_letter_number . ' diturunkan di hub ' . ($hubPool->locationPool?->name ?? '')),
            $hubPool->id,
            $loadingDetail->id
        );

        TrackingEventService::recordStatusHistory(
            'LoadingDetail',
            $loadingDetail->id,
            $prevStatus,
            'at_hub',
            $hubPool->location_pool_id,
            $note
        );

        return $loadingDetail->fresh();
    }
}

