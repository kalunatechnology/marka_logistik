<?php

namespace App\Http\Resources\Deliveries;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class DeliveryResource extends JsonResource
{
    public function toArray($request)
    {
        $log_delivery_operator_loading = $this->deliveryPools->where('pool_type', 'loading')->first();
        $loadingIn = $this->loading?->loading_in;
        $estLoading = $this->estimation_to_loading;
        $isDelayed = false;
        $delayMinutes = 0;
        if ($estLoading) {
            $estCarbon = Carbon::parse($estLoading);
            $compareCarbon = $loadingIn ? Carbon::parse($loadingIn) : (in_array($this->status, ['assigned', 'on_the_way']) ? Carbon::now() : null);
            if ($compareCarbon && $compareCarbon->gt($estCarbon)) {
                $isDelayed = true;
                $delayMinutes = $estCarbon->diffInMinutes($compareCarbon);
            }
        }

        $loadingDetails = $this->loading?->loadingDetails ?? collect();

        return [
            'id' => $this->id,
            'delivery_number' => $this->delivery_number,
            'operation_profile' => $this->operation_profile ?? 'CAR_CARRIER',
            'operation_profile_code' => $this->operation_profile_code ?? ($this->operation_profile ?? 'CAR_CARRIER'),
            'completion_trigger' => $this->operationProfile?->completion_trigger ?? 'ON_RETURN_TO_POOL',
            'trip_type' => $this->trip_type ?? 'round_trip',
            'driver_id' => $this->driver_id,
            'driver_name' => $this->driver?->name ?? '-',
            'assistant_driver_id' => $this->assistant_driver_id,
            'assistant_driver_name' => $this->assistantDriver?->name ?? '-',
            'trailer_id' => $this->trailer_id,
            'trailer' => [
                'id' => $this->trailer?->id,
                'name' => $this->trailer?->name,
                'plate_number' => $this->trailer?->plate_number,
                'type' => $this->trailer?->type,
                'max_unit_capacity' => $this->trailer?->vehicleType?->max_unit_capacity ?? 6,
            ],
            'delivery_date' => Carbon::parse($this->delivery_date)->format('d F Y H:i'),
            'start_date' => $this->start_date ? Carbon::parse($this->start_date)->format('d F Y H:i') : '-',
            'destionation_loading_id' => $this->destinationLoading?->id,
            'destination_loading' => $this->destinationLoading?->name,
            'estimation_to_loading' => Carbon::parse($this->estimation_to_loading)->format('d F Y H:i'),
            'destionation_unloading_id' => $this->destinationUnloading?->id,
            'destination_unloading' => $this->destinationUnloading?->name,
            'status' => $this->status,
            'delivery_pools' => $this->deliveryPools,
            'sla_loading' => [
                'planned_at' => $estLoading,
                'actual_at' => $loadingIn,
                'is_delayed' => $isDelayed,
                'delay_minutes' => $delayMinutes,
            ],
            'shipment_summary' => [
                'total_sjkb' => $loadingDetails->count(),
                'delivered_sjkb' => $loadingDetails->where('is_finished', true)->count(),
            ],
            'tracking_events' => $this->trackingEvents()->with('actor:id,name')->get(),
            'location_logs' => $this->locationLogs()->limit(200)->get(),
            'created_by' => [
                'id' => $this->createdBy?->id,
                'name' => $this->createdBy?->name ?? '-',
            ],
            'updated_at' => Carbon::parse($this->updated_at)->format('d F Y H:i'),
            'log_delivery_operator_loading' => $log_delivery_operator_loading->logDeliveryOperatorPool ?? null,
            'log_driver_checked' => $this->logDriverCheck->driverCheck ?? null,
            'log_assistant_driver_checked' => $this->logDriverCheck->assistantDriverCheck ?? null,
        ];
    }
}
