<?php

namespace App\Http\Resources\Trailers\Trailer;

use Illuminate\Http\Resources\Json\ResourceCollection;

class TrailerListResources extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get trailer lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function typeTrailer($type)
    {
        $data = '';
        switch ($type) {
            case 'semi-trailer':
                $data = 'Semi Trailer';
                break;
            case 'tansya':
                $data = 'Tansya';
                break;
            case 'triple-carrier':
                $data = 'Triple Carrier';
                break;
            case 'single-carrier':
                $data = 'Single Carrier';
                break;
            default:
                $data = 'Unknown';
                break;
        }

        return $data;
    }

    private function transformData($data)
    {
        $hasValidImage = $data->image
            && str_starts_with($data->image, '/storage/')
            && file_exists(public_path(ltrim($data->image, '/')));

        return [
            'id' => $data->id,
            'name' => $data->name,
            'plate_number' => $data->plate_number,
            'type' => $this->typeTrailer($data->type),
            'type_source' => $data->type,
            'is_active' => $data->is_active,
            'is_working' => $data->is_working,
            'image' => $data->image,
            'image_url' => $hasValidImage
                ? config('app.file_upload_endpoint', '') . $data->image
                : null,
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