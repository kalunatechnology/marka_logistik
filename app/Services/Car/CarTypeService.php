<?php

namespace App\Services\Car;

use App\Models\Car;
use App\Models\CarType;

class CarTypeService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = CarType::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('type', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function getById($id)
    {
        $carType = CarType::findOrFail($id);

        return $carType;
    }

    public function create($request)
    {
        $inputs = $request->only([
            'car_id', 'type'

        ]);
        $carType = CarType::create($inputs);
        return $carType;
    }

    public function update($id, $request)
    {
        $inputs = $request->only([
            'car_id', 'type'
        ]);
        $carType = CarType::findOrFail($id);
        $carType->update($inputs);
        return $carType;
    }

    public function delete($id)
    {
        $carType = CarType::findOrFail($id);
        $carType->delete();
        return $carType;
    }
}
