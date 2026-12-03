<?php

namespace App\Services\Deliveries;

use App\Models\DailyCcReadiness;
use App\Models\Delivery;
use Carbon\Carbon;

class SlaControlTowerService
{
    public function getDeliveryKpis(Delivery $delivery): array
    {
        $pools = $delivery->deliveryPools ?? collect();
        $totalStops = $pools->count();
        $completedStops = $pools->filter(fn ($p) => $p->status_pool || $p->stop_status === 'completed')->count();
        $progressPct = $totalStops > 0 ? round(($completedStops / $totalStops) * 100, 1) : 0;

        $loadingIn = $delivery->loading?->loading_in;
        $estLoading = $delivery->estimation_to_loading;
        $slaStatus = 'ON_TIME';
        if ($estLoading) {
            $est = Carbon::parse($estLoading);
            $actual = $loadingIn ? Carbon::parse($loadingIn) : now();
            if ($actual->gt($est)) {
                $slaStatus = 'DELAYED';
            } elseif (!$loadingIn && $actual->diffInMinutes($est, false) <= 30) {
                $slaStatus = 'AT_RISK';
            }
        }

        $details = $delivery->loading?->loadingDetails ?? collect();
        $totalSjkb = $details->count();
        $otifCount = $details->filter(function ($d) {
            return $d->is_finished && $d->shipment_status === 'delivered';
        })->count();

        $dwellMinutes = null;
        if ($delivery->loading?->loading_in && $delivery->loading?->loading_out) {
            $dwellMinutes = Carbon::parse($delivery->loading->loading_in)
                ->diffInMinutes(Carbon::parse($delivery->loading->loading_out));
        }

        return [
            'progress_percent' => $progressPct,
            'completed_stops' => $completedStops,
            'total_stops' => $totalStops,
            'sla_status' => $slaStatus,
            'otif_percent' => $totalSjkb > 0 ? round(($otifCount / $totalSjkb) * 100, 1) : 0,
            'loading_dwell_minutes' => $dwellMinutes,
        ];
    }

    public function getFleetUtilizationSummary(?string $date = null): array
    {
        $targetDate = $date ?? now()->toDateString();
        $records = DailyCcReadiness::whereDate('date', $targetDate)->get();
        $total = $records->count();
        $ready = $records->where('is_ready', true)->count();

        return [
            'date' => $targetDate,
            'total_records' => $total,
            'ready_count' => $ready,
            'readiness_rate_percent' => $total > 0 ? round(($ready / $total) * 100, 1) : 0,
        ];
    }
}

