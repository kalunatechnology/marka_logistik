<?php

namespace App\Actions\Options;

use App\Models\Car;


class GetCarOptions
{
    public function handle()
    {
        $cars = Car::where('is_active', true)->pluck('name', 'id');

        return $cars;
    }
}
