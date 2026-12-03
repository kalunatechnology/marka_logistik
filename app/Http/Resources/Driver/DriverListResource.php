<?php

namespace App\Http\Resources\Driver;

use Illuminate\Http\Resources\Json\ResourceCollection;

class DriverListResource extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get driver lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        $profilePath = $data->user->profile_path ?? null;
        $hasValidProfile = $profilePath
            && str_starts_with($profilePath, '/storage/')
            && file_exists(public_path(ltrim($profilePath, '/')));

        $fallbackAvatar = '/brand/marka-logomark-square-blue.png';

        return [
            'id' => $data->id,
            'profile_path' => $hasValidProfile ? $profilePath : $fallbackAvatar,
            'profile_url' => $hasValidProfile
                ? config('app.file_upload_endpoint', '') . $profilePath
                : $fallbackAvatar,
            'name' => $data->name,
            'email' => $data->user?->email,
            'phone_number' => $data->user?->phone_number,
            'license_number' => $data->license_number,
            'is_active_work' => $data->is_active_work,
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
            "per_page" => (int) $this->perPage(),
            "current_page" => $this->currentPage(),
            "total_pages" => $this->lastPage(),
            "links" => [
                "next" => $this->nextPageUrl()
            ],
        ];
    }
}
