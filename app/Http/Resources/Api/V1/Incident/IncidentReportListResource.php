<?php

namespace App\Http\Resources\Api\V1\Incident;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

class IncidentReportListResource extends ResourceCollection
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
                "message" => "Success get incident report list",
            ],
            'data' => $this->transformCollection($this->collection),
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'title' => $data->title,
            'note' => $data->note,
            'type' => $data->type,
            'status' => $data->status,
            'image_1_path' => $data->image_1_path ? config('app.file_upload_endpoint') . $data->image_1_path : null,
            'image_2_path' => $data->image_2_path ? config('app.file_upload_endpoint') . $data->image_2_path : null,
            'delivery' => $data->delivery ? [
                'id' => $data->delivery->id,
                'delivery_number' => $data->delivery->delivery_number
            ] : null,
            'trailer' => $data->trailer ? [
                'id' => $data->trailer->id,
                'name' => $data->trailer->name,
                'plate_number' => $data->trailer->plate_number,
                'type' => $data->trailer->type,
            ] : null,
            'resolved_at' => Carbon::parse($data->resolved_at)->format('Y-m-d H:i:s') ?? null,
            'resolved_by' => $data->resolvedBy ?  [
                'id' => $data->resolved_by,
                'name' => $data->resolvedBy->name ?? null,
            ] : null,
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }
}
