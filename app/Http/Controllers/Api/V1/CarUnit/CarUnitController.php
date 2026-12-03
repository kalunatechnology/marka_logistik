<?php

namespace App\Http\Controllers\Api\V1\CarUnit;

use App\Http\Controllers\ApiBaseController;
use App\Models\CarUnit;

class CarUnitController extends ApiBaseController
{
    public function getCarUnitBySkjb($loading_detail_id)
    {
        try {
            if (!$loading_detail_id) {
                throw new \Exception("Loading detail id is required");
            }

            $carUnit = CarUnit::with(['car', 'carType', 'carColor'])->where('loading_detail_id', $loading_detail_id)->get()->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->car->name,
                    'position' => $item->unit_position,
                    'chassis_number' => $item->chassis_number,
                    'chassis_number_qrcode' => $item->chassis_number,
                    'is_unloaded' => (bool) $item->is_unloaded,
                    'car_type' => [
                        'id' => $item->carType->id,
                        'name' => $item->carType->type,
                    ],
                    'car_color' => [
                        'id' => $item->carColor->id,
                        'name' => $item->carColor->color,
                    ]
                ];
            });
            return $this->respond([
                "meta" => [
                    "success" => true,
                    "message" => "Success get car unit by skjb"
                ],
                "data" => $carUnit
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
