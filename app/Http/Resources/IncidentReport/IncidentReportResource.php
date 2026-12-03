<?php

namespace App\Http\Resources\IncidentReport;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class IncidentReportResource extends ResourceCollection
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
                "message" => "Success get incident report lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'delivery_id' =>  $data->delivery_id,
            'delivery_number' => $data->delivery->delivery_number ?? null,
            'driver_name' =>  $data->createdBy->name ?? null,
            'admin_name' =>
            $data->resolvedBy->name ?? null,
            'delivery' => [
                'id' => $data->delivery->id ?? null,
                'delivery_number' => $data->delivery->delivery_number ?? null,
            ],
            'createdBy' => [
                'id' => $data->created_by,
                'name' => $data->createdBy->name ?? null,
            ],
            'trailer' => [
                'id' => $data->trailer_id,
                'name' => $data->trailer->name ?? null,
                'plate_number' => $data->trailer->plate_number ?? null,
                'type' => $data->trailer->type ?? null,
            ],
            'resolvedBy' => [
                'id' => $data->resolved_by,
                'name' => $data->resolvedBy->name ?? null,
            ],
            'image_1_path' => ($data->image_1_path && str_starts_with($data->image_1_path, '/storage/') && file_exists(public_path(ltrim($data->image_1_path, '/')))) ? config('app.file_upload_endpoint', '') . $data->image_1_path : null,
            'image_2_path' => ($data->image_2_path && str_starts_with($data->image_2_path, '/storage/') && file_exists(public_path(ltrim($data->image_2_path, '/')))) ? config('app.file_upload_endpoint', '') . $data->image_2_path : null,
            'type' => $data->type,
            'title' => $data->title,
            'status' => $data->status,
            'note' => $data->note,
            'resolved_at' => $data->resolved_at,
            'resolve_note' => $data->resolve_note,
            'created_at' =>  $data->created_at->format('d-m-Y H:i:s'),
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
