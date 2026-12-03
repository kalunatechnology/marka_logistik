<?php

namespace App\Http\Resources\Deliveries;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class DeliveryPoolCheckMapResource extends ResourceCollection
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get Delivery Pool with checked log lists",
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'name' => $data->locationPool?->name ?? ('Titik #' . $data->order),
            'location_pool' => [
                'name' => $data->locationPool?->name,
                'code' => $data->locationPool?->code ?? null,
                'type_area' => $data->locationPool?->type_area,
            ],
            'pool_type' => $data->pool_type,
            'order' => $data->order,
            'checked_date' => $data->checked_date,
            'status' => (bool) $data->status_pool,
            'status_pool' => (bool) $data->status_pool,
            'stop_status' => $data->stop_status ?? ($data->status_pool ? 'completed' : 'pending'),
            'geofence_radius_meters' => $data->locationPool?->geofence_radius_meters ?? 400,
            'latitude' => $data->checkin_latitude ?? $data->deliveryTrailerCheck?->latitude ?? $data->locationPool?->latitude,
            'longitude' => $data->checkin_longitude ?? $data->deliveryTrailerCheck?->longitude ?? $data->locationPool?->longitude,
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }
}
