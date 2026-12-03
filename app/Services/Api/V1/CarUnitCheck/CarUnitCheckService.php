<?php

namespace App\Services\Api\V1\CarUnitCheck;

use App\Models\CarUnit;
use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use App\Models\Delivery;
use App\Models\DeliveryCheckSideCarUnitPosition;
use App\Models\DeliveryCheckSideCarUnitPositionAnswer;
use App\Services\FileServices;

class CarUnitCheckService
{
    public function getQuestionCheck($delivery_id)
    {
        $user = auth('api')->user();
        $delivery = Delivery::with('deliveryPools', 'carUnits')->OTW()->find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        if ($delivery->driver_id != $user->driver->id && $delivery->assistant_driver_id != $user->driver->id) {
            throw new \Exception('You are not assigned to this delivery');
        }

        $carUnits = $delivery->carUnits->whereNotNull('loading_detail_id');

        $checkSideCarUnit = CheckSideCarUnit::all();
        $checkSideCarUnitIndicator = CheckSideCarUnitIndicator::all();

        $data = [];

        foreach ($carUnits as $carUnit) {
            $data[] = [
                'car' => [
                    'id' => $carUnit->id,
                    'unit_position' => $carUnit->unit_position,
                    'chassis_number' => $carUnit->chassis_number,
                    'name' => $carUnit->car->name,
                    'type' => $carUnit->carType->type ?? '-',
                    'color' => $carUnit->carColor->color ?? '-',
                ],
                'check_side_car_unit' => $checkSideCarUnit->map(function ($item) use ($checkSideCarUnitIndicator) {
                    return [
                        'id' => $item->id,
                        'name' => $item->name,
                        'field_name' => $item->field_name,
                        'indicators' => $checkSideCarUnitIndicator->map(function ($indicator) {
                            return [
                                'id' => $indicator->id,
                                'name' => $indicator->name,
                                'field_name' => $indicator->field_name,
                            ];
                        }),
                    ];
                }),
            ];
        }

        return $data;
    }

    public function create($delivery_id, $request)
    {
        $fileService = new FileServices();

        $inputs = $request->only('pool_id', 'check_side');

        $delivery = Delivery::with('deliveryPools', 'carUnits')->OTW()->find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $deliveryPool = $delivery->deliveryPools
            ->where('id', $request->pool_id)
            ->where('pool_type', 'pool_after_loading')
            ->first();

        if (!$deliveryPool) {
            throw new \Exception('Pool not found');
        }

        $checkSideCarUnit = CheckSideCarUnit::all();
        $checkSideCarUnitIndicator = CheckSideCarUnitIndicator::all();

        $dataAnswers = [];
        foreach ($inputs['check_side'] as $checkSide) {
            $image_1_path = null;
            $image_2_path = null;

            $carUnit = CarUnit::find($checkSide['car_unit_id']);
            if (!$carUnit) {
                throw new \Exception('Car unit not found');
            }

            $deliveryCheckSideValidation = DeliveryCheckSideCarUnitPosition::where('delivery_id', $delivery_id)
                ->where('car_unit_id', $checkSide['car_unit_id'])
                ->where('delivery_pool_id', $deliveryPool->id)
                ->first();
            if ($deliveryCheckSideValidation) {
                throw new \Exception("Car unit $carUnit->chassis_number already checked");
            }

            $check1 = $checkSide['image_1'] ?? null;
            $check2 = $checkSide['image_2'] ?? null;

            if ($check1) {
                $image_1_path = $fileService->uploadFile($checkSide['image_1'], 'delivery/check-side-car-unit');
            }

            if ($check2) {
                $image_2_path = $fileService->uploadFile($checkSide['image_2'], 'delivery/check-side-car-unit');
            }

            $data = [
                'delivery_id' => $delivery_id,
                'delivery_pool_id' => $deliveryPool->id,
                'car_unit_id' => $checkSide['car_unit_id'],
                'note' => $checkSide['note'] ?? null,
                'image_1_path' => $image_1_path ?? null,
                'image_2_path' => $image_2_path ?? null,
                'checked_by' => auth('api')->user()->driver->id,
                'status' => true,
            ];

            $deliveryCheckSideCarUnit = DeliveryCheckSideCarUnitPosition::create($data);

            foreach ($checkSide['answers'] as $keyA => $answers) {
                $checkSideCarUnit = CheckSideCarUnit::where('field_name', $keyA)->first();
                if (!$checkSideCarUnit) {
                    throw new \Exception('Check side car unit not found ' . $keyA);
                }

                foreach ($checkSideCarUnitIndicator as $indicator) {
                    $answer = [
                        'delivery_check_side_car_unit_position_id' => $deliveryCheckSideCarUnit->id,
                        'check_side_car_unit_id' => $checkSideCarUnit->id,
                        'check_side_car_unit_indicator_id' => $indicator->id,
                        'answer' => $answers[$indicator->field_name],
                    ];

                    $dataAnswers[] = $answer;
                }
            }
        }

        DeliveryCheckSideCarUnitPositionAnswer::insert($dataAnswers);

        return true;
    }
}
