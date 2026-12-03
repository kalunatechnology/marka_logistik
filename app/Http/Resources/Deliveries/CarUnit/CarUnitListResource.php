<?php

namespace App\Http\Resources\Deliveries\CarUnit;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CarUnitListResource extends ResourceCollection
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
                "message" => "Success get car unit lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'delivery_id' => $data->delivery_id,
            'code' => $data->code,
            'car_id' => $data->car_id,
            'car_type_id' => $data->car_type_id,
            'car_color_id' => $data->car_color_id,
            'car_name' => $data->car->name,
            'car_type_name' => $data->carType?->type,
            'car_color_name' => $data->carColor->color,
            'chassis_number' => $data->chassis_number,
            'unit_position' => $data->unit_position,
            'qr_code_path' => $data->qr_code_path,
            'is_unloaded' => $data->is_unloaded,
            'loading_detail' => $data->loadingDetail ? [
                'id' => $data->loadingDetail->id,
                'travel_letter_number' => $data->loadingDetail->travel_letter_number,
            ] : null,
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
