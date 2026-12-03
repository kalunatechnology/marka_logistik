<?php

namespace App\Actions\Options;

use App\Models\CarUnit;

class GetDeliveryCarUnitOption
{
    public function handle($delivery_id = null, $assigned = false)
    {
        $query = CarUnit::with('car');

        if ($delivery_id) {
            $query->when($delivery_id, function ($q) use ($delivery_id) {
                $q->where('delivery_id', $delivery_id);
            });

            // if assigned is true, then only get the car unit where loading_detail_id is null
            if ($assigned) {
                $query->whereDoesntHave('loadingDetail');
            }
        }

        $carUnits = [];

        foreach ($query->get() as $item) {
            $statusAssigned = $item->loadingDetail ? ' (sjkb:' . $item->loadingDetail->travel_letter_number . ')' : '';
            $carUnits[$item->id] = $item->car->name . ' - ' . $item->chassis_number . $statusAssigned;
        }

        return $carUnits;
    }
}
