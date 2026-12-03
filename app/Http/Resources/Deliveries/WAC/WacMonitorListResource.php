<?php

namespace App\Http\Resources\Deliveries\WAC;

use App\Models\CarUnit;
use App\Models\DeliveryCheckSideCarUnitPosition;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

class WacMonitorListResource extends ResourceCollection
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
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get wac monitor list data"
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'location_pool' => [
                'id' => $data->locationPool->id,
                'name' => $data->locationPool->name,
                'type_area' => $data->locationPool->type_area,
                'latitude' => $data->locationPool->latitude,
                'longitude' => $data->locationPool->longitude,
                'pool_type' => $data->locationPool->pool_type,
            ],
            'pool_type' => $data->pool_type,
            'pool_type_format' => $this->poolType($data->pool_type),
            'status' => $data->status_pool,
            'is_default' => $data->is_default,
            'checked_date' => $data->checked_date ? Carbon::parse($data->checked_date)->format('d-m-Y H:i') : null,
            'order' => $data->order,
            'trailer_checks' => $data->deliveryTrailerCheck ? [
                'id' => $data->deliveryTrailerCheck->id,
                'latitude' => $data->deliveryTrailerCheck->latitude,
                'longitude' => $data->deliveryTrailerCheck->longitude,
            ] : null,
            'car_unit_checks' => $data->deliveryCheckSideCarUnit ? [
                'id' => $data->deliveryCheckSideCarUnit->id,
            ] : null,
            //mengecek apakah ada data false jawaban di car_unit_cheksnya
            'isUnitsEquipmentHaveFalse' => $data->deliveryCheckSideCarUnit ?  $this->checkUnitHaveFalse($data->deliveryCheckSideCarUnit, $data->delivery_id, $data->id) : false,
            // 'deliveryCheckSideCarUnit' => $data->deliveryCheckSideCarUnit ? [],
            'isUnitsConditionHaveFalse' => $data->deliveryCheckSideCarUnit ? $this->checkConditionHaveFalse($data->deliveryCheckSideCarUnit) : false,

            'isTrailerCheckHaveFalse' => $data->deliveryTrailerCheck ? $this->checkIsDeliveryTrailerCheckHaveFalse($data->deliveryTrailerCheck) : false,
            // 'deliveryTrailerCheck' => $data->deliveryTrailerCheck,
        ];
    }

    private function checkIsDeliveryTrailerCheckHaveFalse($deliveryTrailerCheck)
    {
        $deliveryTrailerCheckQuestions = $deliveryTrailerCheck->deliveryTrailerCheckQuestions;

        foreach ($deliveryTrailerCheckQuestions as $question) {
            foreach ($question->deliveryTrailerCheckAnswer as $dtca) {
                if ($dtca->trailerQuestionChoice->value == 0) {
                    return true;
                }
            }
        }

        return false;
    }

    private function checkConditionHaveFalse($deliveryCheckSideCarUnit)
    {
        $answers = $deliveryCheckSideCarUnit->answers;

        foreach ($answers as $answer) {
            if ($answer->answer == 1) {
                if ($answer->checkSideCarUnitIndicators->name != 'Tidak Ada') {
                    return true;
                }
            }
        }

        return false;
    }

    private function checkUnitHaveFalse($deliveryCheckSideCarUnit, $delivery_id, $delivery_pool_id)
    {
        // $answers = $deliveryCheckSideCarUnit->answers;

        // foreach ($answers as $answer) {
        //     if ($answer->answer == 1) {
        //         if ($answer->checkSideCarUnitIndicators->name != 'Tidak Ada') {
        //             return true;
        //         }
        //     }
        // }

        // check unit equipment

        $units = CarUnit::with(['carType', 'carColor', 'checkCarUnitEquipment'])
            ->where('delivery_id', $delivery_id)
            ->get();


        foreach ($units as $unit) {
            $carUnitEquipment = $unit->checkCarUnitEquipment()->loadingDetail()->get();
            $carUnitEquipmentUnloading = $unit->checkCarUnitEquipment()->unloading()->get();

            if ($carUnitEquipment->isNotEmpty() || $carUnitEquipmentUnloading->isNotEmpty()) {
                // Check loading equipment
                if ($carUnitEquipment->isNotEmpty()) {
                    foreach ($carUnitEquipment as $equipment) {
                        if ($equipment->answer == 0) {
                            return true;
                        }
                    }
                }

                // Check unloading equipment
                if ($carUnitEquipmentUnloading->isNotEmpty()) {
                    foreach ($carUnitEquipmentUnloading as $equipment) {
                        if ($equipment->answer == 0) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }


    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }

    private function poolType($type)
    {
        switch ($type) {
            case 'keberangkatan':
                return 'Keberangkatan';
                break;
            case 'pool':
                return 'Rest Point';
                break;
            case 'pool_after_loading':
                return 'Rest Point Loading -> Unloading';
                break;
            case 'loading':
                return 'Loading';
                break;
            case 'unloading':
                return 'Unloading';
                break;
            case 'pulang':
                return 'Pulang';
                break;
            default:
                return 'Pool';
                break;
        }
    }
}
