<?php

namespace App\Http\Resources\Deliveries;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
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
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get Delivery lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'delivery_number' => $data->delivery_number,
            'status' => $data->status,
            'trailer' => $data->trailer?->name ?? '',
            'trailer_plate_number' => $data->trailer?->plate_number ?? '',
            'trailer_id' => $data->log_trailer_check_id,
            'driver' => $data->driver?->name ?? '-',
            'driver_id' => $data->driver?->id,
            'asisstant_driver' => $data->assistantDriver?->name ?? '-',
            'assistant_driver_id' => $data->assistantDriver?->id,
            'delivery_date' => Carbon::parse($data->delivery_date)->timezone('Asia/Jakarta')->format('d F Y H:i'),
            'destination_loading' => $data->destinationLoading?->name ?? '-',
            'destination_loading_code' => $data->destinationLoading?->code ?? '-',
            'estimation_to_loading' => Carbon::parse($data->estimation_to_loading)->format('d F Y H:i'),
            'destination_unloading' => $data->destinationUnloading?->name ?? '-',
            'destination_unloading_code' => $data->destinationUnloading?->code ?? '-',
            'start_date' => $data->start_date ? Carbon::parse($data->start_date)->locale('id')->format('d F Y H:i') : '-',
            'end_date' => $data->end_date ? Carbon::parse($data->end_date)->format('d F Y H:i') : '-',
            'last_position_pool' => $this->getLastPositionPool($data)['name'],
            'last_position_pool_type' => $this->getLastPositionPool($data)['type'],
            'last_position_pool_checked_date' => $this->getLastPositionPool($data)['checked_date'],
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }

    private function getLastPositionPool($delivery)
    {
        $deliveryPools = $delivery->deliveryPools;
        $lastPositionPool = $deliveryPools->where('status_pool', true)->last();

        $result = [
            'name' => $lastPositionPool?->locationPool?->name ?? '',
            'type' => $lastPositionPool?->pool_type ?? '',
            'checked_date' => $lastPositionPool?->checked_date ? Carbon::parse($lastPositionPool->checked_date)->format('d F Y H:i') : '-'
        ];

        return $result;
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
