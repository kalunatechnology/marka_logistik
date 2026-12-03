<?php

namespace App\Http\Resources\Deliveries\Loading;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class LoadingDetailResource extends JsonResource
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
            'data' => [
                'id' => $this->id,
                'author' => $this->loading->author->name,
                'loading_id' => $this->loading_id,
                'travel_letter_number' => $this->travel_letter_number,
                'created_at' => Carbon::parse($this->created_at)->format('d-m-Y H:i:s'),
                'units' => $this->carUnits()->get()->sortBy('unit_position')->map(function ($carUnit) {
                    return [
                        'id' => $carUnit->id,
                        'car_unit_id' => $carUnit->car_unit_id,
                        'chassis_number' => $carUnit->chassis_number,
                        'position' => $carUnit->unit_position,
                        'car' => [
                            'name' => $carUnit->car->name,
                            'merk' => $carUnit->car->merk,
                            'type' => $carUnit->carType->type ?? null,
                            'color' => $carUnit->carColor->color,
                        ],
                    ];
                }),
            ],
            'meta' => [
                'success' => true,
                'message' => 'Data detail loading successfully.'
            ]
        ];
    }
}
