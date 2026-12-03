<?php

namespace App\Actions\Options;

use App\Models\Car;
use App\Models\CarType;
use App\Models\Driver;
use App\Models\Role;


class GetCarTypeOptions
{
    public function handle($id = null)
    {
        if ($id === null) {
            $cars = CarType::where('is_active', true)->pluck('type', 'id');

            return $cars;
        } else {
            $cars = CarType::where('is_active', true)->where('car_id', $id)->pluck('type', 'id');

            return $cars;
        }
    }
}
