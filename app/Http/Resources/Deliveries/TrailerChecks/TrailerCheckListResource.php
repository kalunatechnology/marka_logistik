<?php

namespace App\Http\Resources\Deliveries\TrailerChecks;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TrailerCheckListResource extends ResourceCollection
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
                "message" => "Success get trailer check in pool state lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'pool' =>  [
                'id' => $data->pool->id,
                'name' => $data->pool->name,
                'type_area' => $data->pool->type_area,
                'pool_type' => $data->pool->pool_type,
                'status' => $data->pool->status_pool,
                'is_default' => $data->pool->is_default,
            ],
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
            'upload_status' => $data->upload_status,
            'checked_date' => $data->checked_date ? Carbon::parse($data->checked_date)->format('d-m-Y H:i') : null,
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
