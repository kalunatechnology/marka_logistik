<?php

namespace App\Actions\Options;

use App\Models\Driver;
use Carbon\Carbon;

class GetDriverOptions
{
    public function handle($isWorking = false, ?string $deliveryDate = null)
    {
        $date = $deliveryDate ? Carbon::parse($deliveryDate)->toDateString() : Carbon::today()->toDateString();

        return Driver::isWorking($isWorking)
            ->where(function ($q) use ($date) {
                $q->whereNull('license_expires')->orWhereDate('license_expires', '>=', $date);
            })
            ->whereDoesntHave('dailyMpReadiness', function ($q) use ($date) {
                $q->whereDate('date', $date)->where('is_ready', false);
            })
            ->pluck('name', 'id');
    }

    public function allDriver()
    {
        $driver = Driver::pluck('name', 'id');

        return $driver;
    }
}
