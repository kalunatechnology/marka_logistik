<?php

namespace App\Http\Resources\Deliveries;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class GenerateLetterAssignedResource extends JsonResource
{
    public function toArray($request)
    {

        return [
            'id' => $this->id,
            'delivery_number' => $this->delivery_number,
            'driver_name' => $this->driver->name,
            'assistant_driver_name' => $this->assistantDriver->name,
            'trailer' => [
                'id' => $this->trailer->id,
                'name' => $this->trailer->name,
                'plate_number' => $this->trailer->plate_number,
                'type' => $this->trailer->type,
            ],
            'delivery_date' => Carbon::parse($this->delivery_date)->format('d F Y H:i'),
            'start_date' => Carbon::parse($this->start_date)->format('d F Y H:i'),
            'destination_loading' => $this->destinationLoading->name,
            'estimation_to_loading' => Carbon::parse($this->estimation_to_loading)->format('d F Y H:i'),
            'destination_unloading' => $this->destinationUnloading->name,
            'log_driver_checked' => $this->logDriverCheck->driverCheck,
            'log_assistant_driver_checked' => $this->logDriverCheck->assistantDriverCheck,
            'route_code' => $this->destinationLoading->code . "-" . $this->destinationUnloading->code,
        ];
    }
}
