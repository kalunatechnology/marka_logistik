<?php

namespace App\Http\Resources\Deliveries\Checked;

use Illuminate\Http\Resources\Json\JsonResource;

class SubmitCheckedApdDriverResource extends JsonResource
{

    public function __construct($resource)
    {
        // Ensure you call the parent constructor
        parent::__construct($resource);
        $this->resource = $resource;
    }

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $message = "Success Checked APD";
        $alertType = "success";

        if ($this->status_apd == null) {
            $message = "Cek APD tidak memenuhi syarat, Silangkan lakukan pengecekan ulang hingga memenuhi syarat";
            $alertType = "warning";
        }

        return [
            'data' => [
                'id' => $this->id ?? null,
            ],
            'meta' => [
                'success' => true,
                'message' => $message,
                'alert_type' => $alertType,
            ],
        ];
    }
}
