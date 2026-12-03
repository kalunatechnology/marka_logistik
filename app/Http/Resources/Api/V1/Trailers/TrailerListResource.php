<?php

namespace App\Http\Resources\Api\V1\Trailers;

use Illuminate\Http\Resources\Json\ResourceCollection;

class TrailerListResource extends ResourceCollection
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
            'meta' => [
                "success" => true,
                "message" => "Success get trailer list",
            ],
            'data' => $this->transformCollection($this->collection),
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'name' => $data->name,
            'plate_number' => $data->plate_number,
            'type' => $data->type,
            'is_active' => $data->is_active,
            'is_working' => $data->is_working
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }
}
