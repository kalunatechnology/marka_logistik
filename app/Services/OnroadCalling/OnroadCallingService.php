<?php

namespace App\Services\OnroadCalling;

use App\Models\OnroadCallingStep;

class OnroadCallingService
{
    public function getData($request)
    {
        $search = $request->search;
        $query = OnroadCallingStep::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        $query->orderBy('created_at', 'asc');


        return $query->paginate(10);
    }

    public function getDataById($id)
    {
        $data = OnroadCallingStep::find($id);
        return $data;
    }

    public function create($request)
    {
        $data = new OnroadCallingStep();
        $data->name = $request->name;
        $data->save();

        return $data;
    }

    public function update($id, $request)
    {
        $data = OnroadCallingStep::find($id);
        $data->name = $request->name;
        $data->save();

        return $data;
    }

    public function delete($id)
    {
        $data = OnroadCallingStep::find($id);
        $data->delete();

        return $data;
    }
}
