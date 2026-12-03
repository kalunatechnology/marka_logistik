<?php

namespace App\Http\Resources\Api\V1\Incident;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class IncidentReportResource extends JsonResource
{
    private $message;

    public function __construct($resource, $message)
    {
        // Ensure you call the parent constructor
        parent::__construct($resource);
        $this->resource = $resource;
        $this->message = $message;
    }

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'meta' => [
                'success' => true,
                'message' => $this->message,
            ],
            'data' => [
                'id' => $this->id,
                'delivery_id' =>  $this->delivery_id,
                'delivery' => [
                    'id' => $this->delivery->id ?? null,
                    'delivery_number' => $this->delivery->delivery_number ?? null,
                ],
                'user' => [
                    'id' => $this->created_by,
                    'name' => $this->createdBy->name ?? null,
                ],
                'trailer' => [
                    'id' => $this->trailer_id,
                    'name' => $this->trailer->name ?? null,
                    'plate_number' => $this->trailer->plate_number ?? null,
                    'type' => $this->trailer->type ?? null,
                ],
                'image_1_path' => $this->image_1_path ? config('app.file_upload_endpoint') . $this->image_1_path : null,
                // 'image_1_path' => asset($this->image_1_path),
                'image_2_path' => $this->image_2_path ? config('app.file_upload_endpoint') . $this->image_2_path : null,
                // 'image_2_path' => asset($this->image_2_path),
                'title' => $this->title,
                'note' => $this->note,
                'status' => $this->status,
                'type' => $this->type,
                'resolved_at' => $this->resolved_at,
                'resolvedBy' => [
                    'id' => $this->resolved_by,
                    'name' => $this->resolvedBy->name ?? null,
                ],
                'resolve_note' => $this->resolve_note,
                'created_at' => $this->created_at->format('d-m-Y H:i:s'),
            ]
        ];
    }
}
