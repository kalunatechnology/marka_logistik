<?php

namespace App\Services\Deliveries\Actived\CarUnit;

use App\Models\CarUnit;
use App\Models\Delivery;

class CarUnitService
{
    public function getDataByDeliveryId($id, $request)
    {
        $search = $request->search;
        $query = CarUnit::query();
        // search car units by name
        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        $query->where('delivery_id', $id);
        return $query->paginate(10);
    }

    public function createCarUnit($id, $request)
    {
        $inputs = $request->only([
            'car_id',
            'car_type_id',
            'car_color_id',
            'chassis_number',
            'item_category',
            'item_name',
            'sku_code',
            'quantity_planned',
            'quantity_loaded',
            'uom',
            'weight_kg',
            'volume_cbm',
        ]);

        $deliveries = Delivery::with('trailer.vehicleType', 'carUnits')->findOrFail($id);
        $profile = $deliveries->operation_profile ?? 'CAR_CARRIER';
        $vehicleType = $deliveries->trailer?->vehicleType;

        if ($profile === 'CAR_CARRIER') {
            $maxUnits = $vehicleType?->max_unit_capacity ?? 6;
            if ($deliveries->carUnits->count() >= $maxUnits) {
                throw new \Exception("Car unit sudah mencapai batas armada ({$maxUnits} unit)");
            }
            $inputs['item_category'] = $inputs['item_category'] ?? 'vehicle_unit';
        } else {
            $inputs['item_category'] = $inputs['item_category'] ?? 'general_cargo';
            $maxWeight = (float) ($vehicleType?->max_weight_kg ?? 0);
            $maxVolume = (float) ($vehicleType?->max_volume_cbm ?? 0);
            if ($maxWeight > 0 && ($deliveries->carUnits->sum('weight_kg') + (float) ($inputs['weight_kg'] ?? 0)) > $maxWeight) {
                throw new \Exception("Total berat muatan melebihi kapasitas armada ({$maxWeight} kg)");
            }
            if ($maxVolume > 0 && ($deliveries->carUnits->sum('volume_cbm') + (float) ($inputs['volume_cbm'] ?? 0)) > $maxVolume) {
                throw new \Exception("Total volume muatan melebihi kapasitas armada ({$maxVolume} CBM)");
            }
        }

        $inputs['delivery_id'] = $id;
        $inputs['code'] = now()->format('Ymd') . str()->padLeft(rand(0, 9999), 4, '0');

        return CarUnit::create($inputs);
    }

    public function update($id, $request)
    {
        $inputs = $request->only([
            'car_id',
            'car_type_id',
            'car_color_id',
            'chassis_number',
        ]);

        $carUnit = CarUnit::find($id);
        if (!$carUnit) {
            throw new \Exception('Car unit tidak ditemukan');
        }

        $carUnit->update($inputs);

        return $carUnit;
    }

    public function delete($id)
    {
        $carUnit = CarUnit::find($id);

        if ($carUnit->loading_detail_id) {
            throw new \Exception('Car unit sudah di assign ke SJKB, tidak bisa dihapus');
        }

        $carUnit->forceDelete();
        return $carUnit;
    }
}
