<?php

namespace App\Http\Resources\Readiness;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class GetMPReadinesResource extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get MP Readiness lists",
                // 'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'data' => $data
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }
}
