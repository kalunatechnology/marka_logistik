<?php

namespace App\Http\Resources\Api\V1\Delivery;

use Illuminate\Http\Resources\Json\ResourceCollection;

class DeliveryListResource extends ResourceCollection
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $status = $request->status ? "with status $request->status" : "all completed";
        return [
            'meta' => [
                "success" => true,
                "message" => "Success get delivery lists $status",
                // 'pagination' => $this->metaData()
            ],
            'data' => $this->transformCollection($this->collection)
        ];
    }

    private function transformData($data)
    {
        $userAuth = auth('api')->user();
        return [
            'id' => $data->id,
            'assigned_role' => $data->driver_id == $userAuth->driver->id ? 'driver' : 'assistant_driver',
            'delivery_number' => $data->delivery_number,
            'delivery_number_qrcode' => 'delivery-' . $data->delivery_number,
            'delivery_date' => $data->delivery_date,
            'delivery_start_date' => $data->start_date,
            'delivery_end_date' => $data->end_date,
            'status' => $data->status,
            'loading_destination' => [
                'id' => $data->destinationLoading->id,
                'name' => $data->destinationLoading->name,
                'type_area' => $data->destinationLoading->type_area,
                'pool_type' => $data->destinationLoading->pool_type,
                'latitude' => $data->destinationLoading->latitude,
                'longitute' => $data->destinationLoading->longitute,
            ],
            'estimation_to_loading' => $data->estimation_to_loading,
            'unloading_destination' => [
                'id' => $data->destinationUnloading->id,
                'name' => $data->destinationUnloading->name,
                'type_area' => $data->destinationUnloading->type_area,
                'pool_type' => $data->destinationUnloading->pool_type,
                'latitude' => $data->destinationUnloading->latitude,
                'longitute' => $data->destinationUnloading->longitute,
            ],
            'trailer' => [
                'id' => $data->trailer->id,
                'name' => $data->trailer->name,
                'plate_number' => $data->trailer->plate_number,
                'type' => $data->trailer->type,
            ],
            'driver' => [
                'id' => $data->driver?->id,
                'name' => $data->driver?->name,
                'phone_number' => $data->driver?->phone_number,
                'email' => $data->driver?->email,
            ],
            'assistant_driver' => $data->assistantDriver ? [
                'id' => $data->assistantDriver->id,
                'name' => $data->assistantDriver->name,
                'phone_number' => $data->assistantDriver->phone_number,
                'email' => $data->assistantDriver->email,
            ] : null,
            'loading_details' => $data->loading ? $data->loading->loadingDetails->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'travel_letter_number' => $detail->travel_letter_number,
                    'travel_letter_number_qrcode' => 'sjkb-' . $detail->travel_letter_number,
                    'loading_in' => $detail->loading?->loading_in,
                    'loading_out' => $detail->loading?->loading_out,
                    'pic_author' => $detail->loading?->author?->name ?? '-',
                    'pic_coordinator' => $detail->loading?->coordinator?->name ?? '-',
                ];
            }) : null,
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }

    private function metaData()
    {
        return [
            "total" => $this->total(),
            "count" => $this->count(),
            "per_page" => (int)$this->perPage(),
            "current_page" => $this->currentPage(),
            "total_pages" => $this->lastPage(),
            "links" => [
                "next" => $this->nextPageUrl()
            ],
        ];
    }
}
