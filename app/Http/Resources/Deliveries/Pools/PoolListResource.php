<?php

namespace App\Http\Resources\Deliveries\Pools;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PoolListResource extends ResourceCollection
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
                "message" => "Success get pools lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'location_pool' => $data->locationPool,
            'location_pool_id' => $data->location_pool_id,
            'pool_type' => $data->pool_type,
            'pool_type_format' => $this->poolType($data->pool_type),
            'status' => $data->status_pool,
            'is_default' => $data->is_default,
            'order' => $data->order,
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

    private function poolType($type)
    {
        switch ($type) {
            case 'keberangkatan':
                return 'Keberangkatan';
                break;
            case 'pool':
                return 'Rest Point';
                break;
            case 'pool_after_loading':
                return 'Rest Point Loading -> Unloading';
                break;
            case 'loading':
                return 'Loading';
                break;
            case 'unloading':
                return 'Unloading';
                break;
            case 'pulang':
                return 'Pulang';
                break;
            default:
                return 'Pool';
                break;
        }
    }
}
