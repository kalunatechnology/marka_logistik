<?php

namespace App\Services\LocationPool;

use App\Models\LocationPool;

class LocationService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = LocationPool::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function createData($request)
    {
        $inputs = $request->only([
            'name',
            'description',
            'type_area',
            'pool_type',
            'code',
            'latitude',
            'longitude',
            'is_active'
        ]);

        $inputs['is_active'] = $request->is_active ? true : false;

        return LocationPool::create($inputs);
    }

    public function updateData($request, $id)
    {
        $location = LocationPool::find($id);

        if (!$location) {
            throw new \Exception('Data tidak ditemukan');
        }

        if ($location->is_default) {
            throw new \Exception('Data default dari sistem tidak bisa diubah');
        }

        $inputs = $request->only([
            'name',
            'description',
            'type_area',
            'type_pool',
            'code',
            'latitude',
            'longitude',
            'is_active'
        ]);

        $inputs['is_active'] = $request->is_active ? true : false;

        $location->update($inputs);

        return $location;
    }

    public function deleteData($id)
    {
        $location = LocationPool::find($id);

        if (!$location) {
            throw new \Exception('Data tidak ditemukan');
        }

        if ($location->is_default) {
            throw new \Exception('Data default dari sistem tidak bisa dihapus');
        }

        // $location->delete();

        // update is_active to false 
        $location->update(['is_active' => false]);

        return $location;
    }
}
