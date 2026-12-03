<?php

namespace App\Actions\Options;

use App\Models\CarColor;

class GetCarColorOptions
{
    public function handle($car_id, $car_type_id = null)
    {
        $query = CarColor::where('car_id', $car_id);

        if ($car_type_id !== null && $car_type_id !== '') {
            $byType = (clone $query)->where('car_type_id', $car_type_id)->pluck('color', 'id');
            if ($byType->isNotEmpty()) {
                return $byType;
            }
        }

        $byCar = $query->pluck('color', 'id');
        if ($byCar->isNotEmpty()) {
            return $byCar;
        }

        return CarColor::query()
            ->orderBy('id')
            ->get()
            ->unique('color')
            ->pluck('color', 'id');
    }
}
