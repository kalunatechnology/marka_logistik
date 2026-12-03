<?php

namespace App\Services\Car;

use App\Models\CarColor;
use App\Models\CarType;

class CarColorService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = CarColor::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('color', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function getById($id)
    {
        $carColor = CarColor::findOrFail($id);

        return $carColor;
    }

    public function create($request)
    {
        $inputs = $request->only([
            'car_type_id',
            'color',
            'car_id'
        ]);
        $carColor = CarColor::create($inputs);
        return $carColor;
    }

    public function update($id, $request)
    {
        $inputs = $request->only([
            'car_type_id',
            'color',
            'car_id'
        ]);
        $carColor = CarColor::findOrFail($id);
        $carColor->update($inputs);
        return $carColor;
    }

    public function delete($id)
    {
        $carColor = CarColor::findOrFail($id);
        $carColor->delete();
        return $carColor;
    }
}
