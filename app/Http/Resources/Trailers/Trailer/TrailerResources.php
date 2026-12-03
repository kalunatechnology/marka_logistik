<?php

namespace App\Http\Resources\Trailers\Trailer;

use App\Helpers\Trailers\TrailerType;
use Illuminate\Http\Resources\Json\JsonResource;

class TrailerResources extends JsonResource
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
            'data' => [
                'id' => $this->id,
                'name' => $this->name,
                'plate_number' => $this->plate_number,
                'type' => $this->type,
                'type_text' =>  TrailerType::getType($this->type),
                'brand' => $this->brand ?: '',
                'model' => $this->year ?: '',
                'year' => $this->year ?: '',
                'chassis_number' => $this->chassis_number ?: '',
                'engine_number' => $this->engine_number ?: '',
                'color' => $this->color ?: '',
                // 'image' => $this->image,
                'image_url' => $this->image ? config('app.file_upload_endpoint') . "$this->image" : null,
                'insurance_type' => $this->insurance_type ?: '',
                'general_checkup' => $this->general_checkup ?: '',

                // STNK
                'stnk_number' => $this->stnk_number ?: '',
                'stnk_file_path' => $this->stnk_file,
                // 'stnk_file_url' => $this->stnk_file ? config('app.file_upload_endpoint') . "$this->stnk_file" : null,
                'stnk_expired' => $this->stnk_expired ?: '',

                // KIR
                'kir_number' => $this->kir_number ?: '',
                'kir_file_path' => $this->kir_file,
                // 'kir_file_url' => $this->kir_file ? config('app.file_upload_endpoint') . "$this->kir_file" : null,
                'kir_expired' => $this->kir_expired ?: '',

                // BPKB
                'bpkb_number' => $this->bpkb_number ?: '',
                'bpkb_file_path' => $this->bpkb_file,
                // 'bpkb_file_url' => $this->bpkb_file ? config('app.file_upload_endpoint') . "$this->bpkb_file" : null,
                'bpkb_expired' => $this->bpkb_expired ?: '',

                // CC
                'cc_assurance_number' => $this->cc_assurance_number,
                'cc_assurance_file_path' => $this->cc_assurance_file,
                // 'cc_assurance_file_url' => $this->cc_assurance_file ? config('app.file_upload_endpoint') . "$this->cc_assurance_file" : null,
                'cc_assurance_expired' => $this->cc_assurance_expired,

                'is_active' => $this->is_active,
                'is_working' => $this->is_working,
            ],
            'meta' => [
                'success' => true,
                'message' => $this->message,
                'pagination' => (object)[],
            ],
        ];
    }
}
