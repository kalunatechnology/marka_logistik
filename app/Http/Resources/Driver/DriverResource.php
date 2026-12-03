<?php

namespace App\Http\Resources\Driver;

use Illuminate\Http\Resources\Json\JsonResource;

class DriverResource extends JsonResource
{
    private $message;

    public function __construct($resource, $message)
    {
        parent::__construct($resource);
        $this->resource = $resource;
        $this->message = $message;
    }

    public function toArray($request)
    {
        $profilePath = $this->user->profile_path ?? null;
        $hasValidProfile = $profilePath
            && str_starts_with($profilePath, '/storage/')
            && file_exists(public_path(ltrim($profilePath, '/')));

        $ktpPath = $this->user->photo_ktp_path ?? null;
        $hasValidKtp = $ktpPath && str_starts_with($ktpPath, '/storage/');

        $licensePath = $this->license_file ?? null;
        $hasValidLicense = $licensePath && str_starts_with($licensePath, '/storage/');

        return [
            'data' => [
                'id' => $this->id,
                'user_id' => $this->user_id,
                'name' => $this->name,
                'email' => $this->user?->email,
                'phone_number' => $this->user?->phone_number,
                'profile_url' => $hasValidProfile
                    ? config('app.file_upload_endpoint', '') . $profilePath
                    : null,
                'born_city' => $this->user?->born_city,
                'born_date' => $this->user?->born_date,
                'ktp_number' => $this->user?->ktp_number,
                'address' => $this->user?->address ?: '',
                'photo_ktp_url' => null,
                'photo_ktp_file_path' => $hasValidKtp ? $ktpPath : null,
                'is_active_work' => $this->is_active_work,

                'license_number' => $this->license_number,
                'license_category' => $this->license_category,
                'license_expires' => $this->license_expires,
                'license_file_url' => null,
                'license_file_path' => $hasValidLicense ? $licensePath : null,
            ],
            'meta' => [
                'success' => true,
                'message' => $this->message,
                'pagination' => (object)[],
            ],
        ];
    }
}
