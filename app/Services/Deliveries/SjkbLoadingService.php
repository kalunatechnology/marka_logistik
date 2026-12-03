<?php

namespace App\Services\Deliveries;

use App\Models\LoadingDetail;

class SjkbLoadingService
{
    public function getData($request, $type = "view")
    {

        $start_loading_in = $request->start_loading_in;
        $end_loading_in = $request->end_loading_in;

        $start_unloading_in = $request->start_unloading_in;
        $end_unloading_in = $request->end_unloading_in;

        $start_delivery_date = $request->start_delivery_date;
        $end_delivery_date = $request->end_delivery_date;

        $destination_loading = $request->destination_loading;
        $destination_unloading = $request->destination_unloading;
        $driver_id = $request->driver_id;
        $assistant_driver_id = $request->assistant_driver_id;
        $trailer_id = $request->trailer_id;
        $unload_status = $request->unload_status;
        $delivery_status = $request->delivery_status;
        $search = $request->search;

        $data = LoadingDetail::with('loading', 'loading.delivery', 'unloading');

        $data->when(request('search', false), function ($q, $search) {
            $q->where(function ($query) use ($search) {
                $query->where('travel_letter_number', 'like', '%' . $search . '%')
                    ->orWhereHas('loading.delivery', function ($q) use ($search) {
                        $q->where('delivery_number', 'like', '%' . $search . '%');
                    });
            });
        });

        $data->when(request('start_loading_in', false) && request('end_loading_in', false), function ($q) use ($start_loading_in, $end_loading_in) {
            $q->whereHas('loading', function ($query) use ($start_loading_in, $end_loading_in) {
                $query->whereBetween('loading_in', [$start_loading_in, $end_loading_in]);
            });
        });

        $data->when(request('start_unloading_in', false) && request('end_unloading_in', false), function ($q) use ($start_unloading_in, $end_unloading_in) {
            $q->whereHas('unloading', function ($query) use ($start_unloading_in, $end_unloading_in) {
                $query->whereBetween('unloading_in', [$start_unloading_in, $end_unloading_in]);
            });
        });

        $data->when(request('start_delivery_date', false) && request('end_delivery_date', false), function ($q) use ($start_delivery_date, $end_delivery_date) {
            $q->whereHas('loading.delivery', function ($query) use ($start_delivery_date, $end_delivery_date) {
                $query->whereBetween('delivery_date', [$start_delivery_date, $end_delivery_date]);
            });
        });

        $data->when(request('destination_loading', false), function ($q) use ($destination_loading) {
            $q->whereHas('loading.delivery', function ($query) use ($destination_loading) {
                $query->where('destionation_loading_id', $destination_loading);
            });
        });

        $data->when(request('destination_unloading', false), function ($q) use ($destination_unloading) {
            $q->whereHas('destinationUnloading.locationPool', function ($query) use ($destination_unloading) {
                $query->where('id', $destination_unloading);
            });
        });

        $data->when(request('driver_id', false), function ($q) use ($driver_id) {
            $q->whereHas('loading.delivery.driver', function ($query) use ($driver_id) {
                $query->where('id', $driver_id);
            });
        });

        $data->when(request('assistant_driver_id', false), function ($q) use ($assistant_driver_id) {
            $q->whereHas('loading.delivery.assistantDriver', function ($query) use ($assistant_driver_id) {
                $query->where('id', $assistant_driver_id);
            });
        });

        $data->when(request('trailer_id', false), function ($q) use ($trailer_id) {
            $q->whereHas('loading.delivery.trailer', function ($query) use ($trailer_id) {
                $query->where('id', $trailer_id);
            });
        });

        $data->when(request('delivery_status', false), function ($q) use ($delivery_status) {
            $q->whereHas('loading.delivery', function ($query) use ($delivery_status) {
                $query->where('status', $delivery_status);
            });
        });

        $data->when(request('unload_status', false), function ($q) use ($unload_status) {
            if ($unload_status == "true") {
                $q->whereHas('unloading');
            } elseif ($unload_status == "false") {
                $q->whereDoesntHave('unloading');
            }
        });

        return $type == "view" ? $data->paginate(10) : $data->get();
    }
}
