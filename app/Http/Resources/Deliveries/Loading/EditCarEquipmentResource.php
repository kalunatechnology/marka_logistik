<?php

namespace App\Http\Resources\Deliveries\Loading;

use Illuminate\Http\Resources\Json\JsonResource;

class EditCarEquipmentResource extends JsonResource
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
            'id' => $this->id,
            'car_unit_id' => $this->car_unit_id,
            'car_unit_equipment_id' => $this->car_unit_equipment_id,
            'checkable_type' => $this->checkable_type,
            'checkable_id' => $this->checkable_id,
            'answer' => $this->answer,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'name' => $this->carUnitEquipment->name,
            'position_car' => $this->carUnit->unit_position,
        ];
    }
}
