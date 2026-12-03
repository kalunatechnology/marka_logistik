<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use App\Models\Trailer;
use Carbon\Carbon;

class ThreePlKpiService
{
    public function calculateForActiveCompany(?Carbon $from = null, ?Carbon $to = null): array
    {
        $totalTrailers = Trailer::count();
        $activeTrailers = Trailer::where('is_active', true)->count();
        $fleetAvailability = $totalTrailers > 0
            ? round(($activeTrailers / $totalTrailers) * 100, 1)
            : 100.0;

        $ordersQuery = MovementOrder::where('domain_category', 'THREE_PL_UNIVERSAL');
        if ($from) {
            $ordersQuery->where('created_at', '>=', $from);
        }
        if ($to) {
            $ordersQuery->where('created_at', '<=', $to);
        }
        $orders = $ordersQuery->get();

        // 1. OTIF Rate
        $finishedOrders = $orders->filter(function ($ord) {
            return in_array($ord->lifecycle_status, ['COMPLETED', 'RECONCILED']);
        });

        $otifRate = 100.0;
        if ($finishedOrders->isNotEmpty()) {
            $otifCount = $finishedOrders->filter(function ($ord) {
                $notDiscrepancy = $ord->resolution_status !== 'DISCREPANCY';
                $onTime = (!$ord->planned_arrival_at || !$ord->actual_arrival_at)
                    ? true
                    : Carbon::parse($ord->actual_arrival_at)->lte(Carbon::parse($ord->planned_arrival_at));
                return $notDiscrepancy && $onTime;
            })->count();

            $otifRate = round(($otifCount / $finishedOrders->count()) * 100, 1);
        }

        // 2. Empty Miles %
        $actualDist = (float) $orders->sum('actual_distance_km');
        $emptyDist = (float) $orders->sum('empty_distance_km');
        $totalDist = $actualDist + $emptyDist;
        $emptyMilesPct = $totalDist > 0 ? round(($emptyDist / $totalDist) * 100, 1) : null;

        // 3. Cost Per KM
        $actualCost = (float) $orders->sum('actual_cost_idr');
        if ($actualCost <= 0 && $orders->isNotEmpty()) {
            $actualCost = (float) MovementOcrSettlement::whereIn('movement_order_id', $orders->pluck('id'))->sum('total_actual_cost_idr');
        }
        $costPerKm = ($totalDist > 0 && $actualCost > 0) ? (int) round($actualCost / $totalDist) : null;

        // 4. Depot Turnaround Min (actual_dispatch_at - origin_gate_in_at)
        $depotOrders = $orders->filter(function ($ord) {
            return $ord->actual_dispatch_at && $ord->origin_gate_in_at;
        });
        $depotTurnaroundMin = null;
        if ($depotOrders->isNotEmpty()) {
            $totalMin = $depotOrders->sum(function ($ord) {
                return max(0, Carbon::parse($ord->origin_gate_in_at)->diffInMinutes(Carbon::parse($ord->actual_dispatch_at)));
            });
            $depotTurnaroundMin = round($totalMin / $depotOrders->count(), 1);
        }

        // 5. OCR Pending Approval from movement_ocr_settlements
        $ocrPending = MovementOcrSettlement::whereIn('status', ['SUBMITTED', 'CASHIER_VERIFIED'])->count();

        return [
            'fleet_availability' => $fleetAvailability,
            'otif_rate' => $otifRate,
            'empty_miles_pct' => $emptyMilesPct,
            'depot_turnaround_min' => $depotTurnaroundMin,
            'ocr_pending_approval' => $ocrPending,
            'cost_per_km' => $costPerKm,
        ];
    }
}
