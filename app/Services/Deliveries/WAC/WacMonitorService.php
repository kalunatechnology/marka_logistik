<?php

namespace App\Services\Deliveries\WAC;

use App\Models\CarUnit;
use App\Models\DeliveryCheckSideCarUnitPosition;
use App\Models\DeliveryPool;
use App\Models\DeliveryTrailerCheck;

class WacMonitorService
{
    public function getData($delivery_id)
    {
        $query = DeliveryPool::query();

        $query->where('delivery_id', $delivery_id)->where('status_pool', true)->orderBy('order', 'asc');

        return $query->get();
    }

    public function getTrailerCheck($delivery_trailer_check_id)
    {
        $delivery_trailer_check = DeliveryTrailerCheck::find($delivery_trailer_check_id);
        if (!$delivery_trailer_check) throw new \Exception('Delivery Trailer Check not found', 404);

        return $delivery_trailer_check;
    }

    public function getCarUnitCheck($delivery_id, $delivery_car_unit_check_id, $delivery_pool_id)
    {
        $units = CarUnit::with(['carType', 'carColor', 'checkCarUnitEquipment'])->where('delivery_id', $delivery_id)->get();

        $unitnew = [];
        foreach ($units as $unit) {
            $deliveryCheckSide = DeliveryCheckSideCarUnitPosition::with(['answers.checkSideCarUnits', 'answers.checkSideCarUnitIndicators'])
                ->where('car_unit_id', $unit->id)
                ->where('delivery_pool_id', $delivery_pool_id)
                ->first();

            $unitnew[] = [
                'id' => $unit->id,
                'code' => $unit->code,
                'chassis_number' => $unit->chassis_number,
                'unit_position' => $unit->unit_position,
                'is_unloaded' => $unit->is_unloaded,
                'car_name' => $unit->car->name,
                'car_type' => $unit->carType->type,
                'car_color' => $unit->carColor->color,
                'loading_detail_id' => $unit->loading_detail_id,
                'carUnitEquipment' => $unit->checkCarUnitEquipment()->loadingDetail()->get(),
                'carUnitEquipmentUnloading' => $unit->checkCarUnitEquipment()->unloading()->get(),
                'deliveryCheckSide' => $deliveryCheckSide
            ];
        }

        // make collection
        $collection = collect($unitnew);


        return $collection;
    }

    public function deleteTrailerCheck($delivery_trailer_check_id)
    {
        $data = DeliveryTrailerCheck::find($delivery_trailer_check_id);

        if (!$data) throw new \Exception('Data not found', 404);

        // change status_pool to false
        DeliveryPool::where('id', $data->delivery_pool_id)
            ->update([
                'status_pool' => false,
                'checked_date' => null
            ]);

        $data->delete();

        return $data;
    }
}
