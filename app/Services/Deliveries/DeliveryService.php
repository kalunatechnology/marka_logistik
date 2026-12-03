<?php

namespace App\Services\Deliveries;

use App\Models\Delivery;
use App\Models\LocationPool;
use Carbon\Carbon;

class DeliveryService
{
    public function getData($request, $status = null)
    {
        $search = $request->search;
        $date = $request->date;
        $sort = $request->sort ?? 'oldest';
        $query = Delivery::query();

        $query->when($status, function ($q) use ($status) {
            $q->where('status', $status);
        });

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

    public function getNewDeliveryDashboard()
    {
        $deliveries = Delivery::orderBy('created_at', direction: 'desc')->take(5)->get();
        return $deliveries;
    }

    public function getCountByStatus($request, $status = null)
    {
        $query = Delivery::query();
        $type = $request->type;

        if ($type != 'custom_month') {
            $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : null;
            $endDate = $request->end_date ? Carbon::parse(time: $request->end_date)->endOfDay() : null;
        }

        if ($type == 'last_month') {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
        } else if ($type == 'last_year') {
            $startDate = Carbon::now()->startOfYear();
            $endDate = Carbon::now()->endOfYear();
        } else if ($type == 'custom_date') {
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate = Carbon::parse($request->end_date)->endOfDay();
        } else if ($type == 'custom_year') {
            $startDate = Carbon::parse($request->start_date)->startOfYear();
            $endDate = Carbon::parse($request->end_date)->endOfYear();
        } else if ($type == 'custom_month') {
            $formatStartDate = Carbon::createFromFormat('m-Y', $request->start_date);
            $formatEndDate = Carbon::createFromFormat('m-Y', $request->end_date);
            $startDate = $formatStartDate->startOfMonth();
            $endDate = $formatEndDate->endOfMonth();
        }


        // $start_date = $request->start_date
        //     ? Carbon::parse($request->start_date)->startOfDay()
        //     : Carbon::now()->startOfMonth()->startOfDay();

        // $end_date = $request->end_date
        //     ? Carbon::parse($request->end_date)->endOfDay()
        //     : Carbon::now()->endOfMonth()->endOfDay();

        if ($status !== null) {
            $query->where('status', $status);
        }

        $query->whereBetween('delivery_date', [$startDate, $endDate]);


        return $query->count();
    }

    public function getCountByPoolId($poolId, $request)
    {
        $type = $request->type;

        if ($type != 'custom_month') {
            $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : null;
            $endDate = $request->end_date ? Carbon::parse(time: $request->end_date)->endOfDay() : null;
        }

        if ($type == 'last_month') {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
        } else if ($type == 'last_year') {
            $startDate = Carbon::now()->startOfYear();
            $endDate = Carbon::now()->endOfYear();
        } else if ($type == 'custom_date') {
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate = Carbon::parse($request->end_date)->endOfDay();
        } else if ($type == 'custom_year') {
            $startDate = Carbon::parse($request->start_date)->startOfYear();
            $endDate = Carbon::parse($request->end_date)->endOfYear();
        } else if ($type == 'custom_month') {
            $formatStartDate = Carbon::createFromFormat('m-Y', $request->start_date);
            $formatEndDate = Carbon::createFromFormat('m-Y', $request->end_date);
            $startDate = $formatStartDate->startOfMonth();
            $endDate = $formatEndDate->endOfMonth();
        }



        $delivery = Delivery::where(column: 'destionation_unloading_id', operator: $poolId)
            ->whereBetween('delivery_date', [$startDate, $endDate]);


        $semi_trailer = (clone $delivery)->whereHas('trailer', function ($query) {
            $query->where('type', 'semi-trailer');
        })->count();

        $tansya = (clone $delivery)->whereHas('trailer', function ($query) {
            $query->where('type', 'tansya');
        })->count();

        $triple_carrier = (clone $delivery)->whereHas('trailer', function ($query) {
            $query->where('type', 'triple-carrier');
        })->count();

        $single_carrier = (clone $delivery)->whereHas('trailer', function ($query) {
            $query->where('type', 'single-carrier');
        })->count();

        return [
            'total' => $delivery->count(),
            'trailer' => [
                'semi_trailer' => $semi_trailer,
                'tansya' => $tansya,
                'triple_carrier' => $triple_carrier,
                'single_carrier' => $single_carrier,
            ]
        ];
    }

    public function getCountByPoolAndTrailerType($poolId, $request)
    {
        //$table->enum('type', ['semi-trailer', 'tansya', 'triple-carrier', 'single-carrier']);
        $query = Delivery::query();

        // $query = $query->where('', $poolId);
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('created_at', [Carbon::parse($request->start_date)->startOfDay(), Carbon::parse($request->end_date)->endOfDay()]);
        }
        $delivery = Delivery::where('destionation_unloading_id', $poolId);

        $semi_trailer = $delivery->whereHas('trailer', function ($query) {
            $query->where('type', 'semi-trailer');
        })->count();

        $tansya = $delivery->whereHas('trailer', function ($query) {
            $query->where('type', 'tansya');
        })->count();

        $triple_carrier = $delivery->whereHas('trailer', function ($query) {
            $query->where('type', 'triple-carrier');
        })->count();

        $single_carrier = $delivery->whereHas('trailer', function ($query) {
            $query->where('type', 'single-carrier');
        })->count();

        return [
            'semi_trailer' => $semi_trailer,
            'tansya' => $tansya,
            'triple_carrier' => $triple_carrier,
            'single_carrier' => $single_carrier,
        ];
    }

    public function getPoolId($name)
    {
        return LocationPool::where('name', $name)->first()?->id;
    }
}
