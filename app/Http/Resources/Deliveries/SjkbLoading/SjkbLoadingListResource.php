<?php

namespace App\Http\Resources\Deliveries\SjkbLoading;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class SjkbLoadingListResource extends ResourceCollection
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
                "message" => "Success get sjkb loading lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'delivery_id' => $data->loading?->delivery?->id,
            'delivery_number' => $data->loading?->delivery?->delivery_number,
            'delivery_date' => $data->loading?->delivery?->delivery_date ? Carbon::parse($data->loading->delivery->delivery_date)->format('d F Y H:i') : null,
            'delivery_start_date' => $data->loading?->delivery?->start_date ? Carbon::parse($data->loading->delivery->start_date)->format('d F Y H:i') : null,
            'delivery_end_date' => $data->loading?->delivery?->end_date ? Carbon::parse($data->loading->delivery->end_date)->format('d F Y H:i') : null,
            'delivery_status' => $data->loading?->delivery?->status,
            'destination_loading' => $data->loading?->delivery?->destinationLoading?->name,
            'destination_unloading' => $data->destinationUnloading?->locationPool?->name,
            'travel_letter_number' => $data->travel_letter_number,
            'loading_in' => isset($data->loading) && $data->loading->loading_in != null ? Carbon::parse($data->loading->loading_in)->format('d F Y H:i') : null,
            'loading_out' => isset($data->loading) && $data->loading->loading_out != null ? Carbon::parse($data->loading->loading_out)->format('d F Y H:i') : null,
            'unloading_in' => $data->unloading ? Carbon::parse($data->unloading->unloading_in)->format('d F Y H:i') : null,
            'unloading_out' => $data->unloading ? Carbon::parse($data->unloading->unloading_out)->format('d F Y H:i') : null,
            'is_finished' => $data->is_finished,
            'unloading' => $data->unloading ? true : false,
            'car_unit' => count($data->carUnits),
            'driver' => $data->loading?->delivery?->driver?->name,
            'assistant_driver' => $data->loading?->delivery?->assistantDriver?->name,
            'trailer' => $data->loading?->delivery?->trailer?->plate_number,
            'car_units' => $data->carUnits->transform(function ($carUnit) {
                return [
                    'chassis_number' => $carUnit->chassis_number,
                    'merk' => $carUnit->car?->merk,
                    'type' => $carUnit->carType?->type,
                    'name' => $carUnit->car?->name,
                    'color' => $carUnit->carColor?->color,
                    'unit_position' => $carUnit->unit_position,
                ];
            }),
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
