<?php

namespace App\Http\Resources\Api\V1\Profile;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    private $message;
    public function __construct($resource, $message)
    {
        // Ensure you call the parent constructor
        parent::__construct($resource);
        $this->resource = $resource;

        $this->message = $message;
    }
    public function toArray($request)
    {
        return [
            'data' => [
                'name' => $this->name,
                'email' => $this->email,
                'phone_number' => $this->phone_number,
                'profile_path' => $this->profile_path ? config('app.file_upload_endpoint') . $this->profile_path : null,
                'born_city' => $this->born_city,
                'born_date' => $this->born_date,
                'ktp_number' => $this->ktp_number,
                'address' => $this->address,
                'license_number' => $this->driver->license_number ?? null,
                'license_category' => $this->driver->license_category ?? null,
                'license_expires_at' => Carbon::parse($this->driver->license_expires)->format('d F Y') ?? null,
                'status_license' => $this->driver->license_expires > Carbon::now() ? 'Aktif' : 'Tidak Aktif',
                'status_work' => (bool) $this->driver->is_active_work,
                // 'photo_ktp_path' => $this->photo_ktp_path ? asset($this->photo_ktp_path) : null,
            ],
            'meta' => [
                'success' => true,
                'message' => $this->message,
                'pagination' => (object)[],
            ],
        ];
    }
}
