<?php

namespace App\Services\Deliveries\Actived;

use App\Models\Delivery;

class ActivedService
{
    public function getData($request)
    {
        $search = $request->search;
        $date = $request->date;
        $sort = $request->sort ?? 'oldest';
        $query = Delivery::OTW();

        if (!in_array($sort, ['latest', 'oldest'])) {
            throw new \InvalidArgumentException('Invalid sort value.');
        }

        $query->when($search, function ($q) use ($search) {
            $q->where('delivery_number', 'like', '%' . $search . '%');
        });

        $query->when($date, function ($q) use ($date) {
            $q->whereDate('start_date', $date);
        });

        $query->when($sort, function ($q) use ($sort) {
            $q->orderBy('id', $sort == 'latest' ? 'desc' : 'asc');
        });

        return $query->paginate(10);
    }

    public function getById($id)
    {
        $delivery = Delivery::with([
            'loading',
            'driver',
            'assistantDriver',
            'trailer',
            'destinationLoading',
            'destinationUnloading',
            'deliveryPools.logDeliveryOperatorPool.operator' => function ($query) {
                $query->withTrashed();
            },
            'createdBy',
            'logDriverCheck'
        ])->find($id);

        return $delivery;
    }

    public function deleteData($id)
    {
        // Validate the delivery status is not on_the_way
        $delivery = Delivery::find($id);

        if (is_null($delivery)) {
            throw new \Exception('Delivery not found');
        }

        // change status trailer to is_working false
        $delivery->trailer->update([
            'is_working' => false
        ]);

        // change status driver to is_active_work false
        $delivery->driver->update([
            'is_active_work' => false
        ]);

        // change status assistant driver to is_active_work false
        $delivery->assistantDriver->update([
            'is_active_work' => false
        ]);

        $delivery->forceDelete();

        return $delivery;
    }
}
