<?php

namespace App\Actions\Options;

use App\Models\Trailer;
use Carbon\Carbon;

class GetTrailerOptions
{
    public function handle($isWorking = false, ?string $deliveryDate = null)
    {
        $date = $deliveryDate ? Carbon::parse($deliveryDate)->toDateString() : Carbon::today()->toDateString();

        return Trailer::where('is_working', $isWorking)
            ->where('is_active', true)
            ->where(function ($q) use ($date) {
                $q->whereNull('stnk_expired')->orWhereDate('stnk_expired', '>=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('kir_expired')->orWhereDate('kir_expired', '>=', $date);
            })
            ->whereDoesntHave('dailyCcReadiness', function ($q) use ($date) {
                $q->whereDate('date', $date)->where('is_ready', false);
            })
            ->pluck('plate_number', 'id');
    }

    public function allTrailer()
    {
        $trailer = Trailer::pluck('plate_number', 'id');
        return $trailer;
    }
}
