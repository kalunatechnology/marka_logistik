<?php

namespace App\Services\UnitEquipment;

use App\Http\Requests\UnitEquipment\UpdateCarUnitEquipmentRequest;
use App\Models\CarUnitEquipment;

class CarUnitEquipmentService{

    public function getData($request){

        $search = $request->search;

        // Get CarUnitEquipment

        $query = CarUnitEquipment::query();

        // Filter By Params
        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function createData($request){

        $inputs = $request->only([
            'name',
        ]);

        $slug = strtolower(str_replace(' ', '_', $inputs['name']));
        $inputs['field'] = $slug;
        $inputs['status'] = true;

        $carUnitEquipment = CarUnitEquipment::create($inputs)->fresh();
        return $carUnitEquipment;
    }

    public function updateData($request, $id){
        $carUnitEquipment = CarUnitEquipment::find($id);

        if(!$carUnitEquipment){
            throw new \Exception('Car Unit Equipment not found');
        }

        $inputs = $request->only([
            'name',
        ]);

        $slug = strtolower(str_replace(' ', '_', $inputs['name']));
        $inputs['field'] = $slug;
        $inputs['status'] = true;


        

        $carUnitEquipment->update($inputs);
        return $carUnitEquipment;

    }

    public function deleteData($id){
        $carUnitEquipment = CarUnitEquipment::findOrFail(($id));

        $carUnitEquipment->delete();

        return $carUnitEquipment;
    }

}