<?php

namespace App\Services\Car;

use App\Models\Car;

class CarService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = Car::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function getById($id)
    {
        $car = Car::findOrFail($id);

        return $car;
    }

    public function create($request)
    {
        $inputs = $request->only([
            'name',
            'merk'
        ]);

        $lastCar = Car::latest('id')->first();
        $lastCodeNumber = (int) preg_replace('/\D/', '', $lastCar?->code ?? '0');
        $lastCodeNumber += 1;
        $code = 'CAR-' . str_pad($lastCodeNumber, 4, '0', STR_PAD_LEFT);

        $inputs['code'] = $code;
        $car = Car::create($inputs);

        return $car;
    }


    public function update($id, $request)
    {
        $inputs = $request->only([
            'name',
            'code',
            'merk'
        ]);
        $car = Car::findOrFail($id);
        $car->update($inputs);
        return $car;
    }

    public function delete($id)
    {
        $car = Car::findOrFail($id);
        $car->delete();
        return $car;
    }
}
