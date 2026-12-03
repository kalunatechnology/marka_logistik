<?php

namespace App\Http\Resources\Deliveries\Checked;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CheckDriverListResource extends ResourceCollection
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
                "message" => "Success get user lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'delivery_number' => $data->is_assistant == 1 ? $data->logDeliveryAssistant?->delivery?->delivery_number : $data->logDeliveryDriver?->delivery?->delivery_number,
            'delivery_date' => $data->is_assistant == 1 ? Carbon::parse($data->logDeliveryAssistant?->delivery?->delivery_date)->format('Y-m-d H:i')  : Carbon::parse($data->logDeliveryDriver?->delivery?->delivery_date)->format('Y-m-d H:i'),
            'driver' => $data->driver->name,
            'is_assistant' => $data->is_assistant,

            'temperature' => $data->temperature,
            'alcohol' => $data->alcohol,
            'blood_pressure_sistolik' => $data->blood_pressure_sistolik,
            'blood_pressure_diastolik' => $data->blood_pressure_diastolik,
            'responsibility' => $data->responsibility,
            'note_health_check' => $data->note_health_check,
            'status_health' => $data->status_health,

            'uniform' => $data->uniform,
            'glove' => $data->glove,
            'helm' => $data->helm,
            'shoes' => $data->shoes,
            'note_apd_check' => $data->note_apd_check,

            'status_apd' => $data->status_apd,
            'created_at' => Carbon::parse($data->created_at)->format('Y-m-d H:i'),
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
