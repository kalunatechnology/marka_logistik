<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use App\Models\Trailer;
use Carbon\Carbon;

class CorporateAssetKpiService
{
    public function calculateForActiveCompany(?Carbon $from = null, ?Carbon $to = null): array
    {
        // Fleet & EV metrics (scoped by BelongsToCompany on Trailer)
        $trailers = Trailer::all(['id', 'name', 'type', 'is_active']);
        $totalTrailers = $trailers->count();
        $activeTrailers = $trailers->where('is_active', true)->count();
        $evTrailers = $trailers->filter(function ($trailer) {
            $name = strtolower((string) ($trailer->name ?? ''));
            $type = strtolower((string) ($trailer->type ?? ''));

            return str_contains($name, 'ev')
                || str_contains($name, 'listrik')
                || str_contains($name, 'electric')
                || str_contains($type, 'electric');
        })->count();

        $fleetUtilizationPct = $totalTrailers > 0
            ? round(($activeTrailers / $totalTrailers) * 100, 1)
            : 100.0;

        $greenFleetPct = $totalTrailers > 0
            ? round(($evTrailers / $totalTrailers) * 100, 1)
            : 0.0;

        // Orders scoped to CORPORATE_ASSET (or null)
        $ordersQuery = MovementOrder::withCount('custodyLogs')
            ->where(function ($q) {
                $q->where('domain_category', 'CORPORATE_ASSET')
                    ->orWhereNull('domain_category');
            });

        if ($from) {
            $ordersQuery->where('created_at', '>=', $from);
        }
        if ($to) {
            $ordersQuery->where('created_at', '<=', $to);
        }

        $orders = $ordersQuery->get();

        // 1. Dedicated SLA / OTIF Rate (%)
        $finishedOrders = $orders->filter(function ($ord) {
            return in_array($ord->lifecycle_status, ['COMPLETED', 'RECONCILED'], true);
        });

        $dedicatedSlaOtifPct = 100.0;
        if ($finishedOrders->isNotEmpty()) {
            $otifCount = $finishedOrders->filter(function ($ord) {
                $notDiscrepancy = $ord->resolution_status !== 'DISCREPANCY';
                $onTime = (!$ord->planned_arrival_at || !$ord->actual_arrival_at)
                    ? true
                    : Carbon::parse($ord->actual_arrival_at)->lte(Carbon::parse($ord->planned_arrival_at));

                return $notDiscrepancy && $onTime;
            })->count();

            $dedicatedSlaOtifPct = round(($otifCount / $finishedOrders->count()) * 100, 1);
        }

        // 4. BAST 2-Pihak & e-POD Compliance (%)
        $activeOrDoneOrders = $orders->filter(function ($ord) {
            return in_array($ord->lifecycle_status, ['DISPATCHED', 'IN_TRANSIT', 'ARRIVED', 'RECONCILED', 'COMPLETED'], true);
        });

        $bastCompliancePct = 100.0;
        if ($activeOrDoneOrders->isNotEmpty()) {
            $compliantCount = $activeOrDoneOrders->filter(function ($ord) {
                return (int) $ord->custody_logs_count >= 1;
            })->count();

            $bastCompliancePct = round(($compliantCount / $activeOrDoneOrders->count()) * 100, 1);
        }

        // 5. Operational Cost per KM & Empty Miles %
        $actualDist = (float) $orders->sum('actual_distance_km');
        $emptyDist = (float) $orders->sum('empty_distance_km');
        $totalDist = $actualDist + $emptyDist;

        $emptyMilesRatioPct = $totalDist > 0
            ? round(($emptyDist / $totalDist) * 100, 1)
            : 0.0;

        $actualCost = (float) $orders->sum('actual_cost_idr');
        if ($actualCost <= 0) {
            $actualCost = (float) MovementOcrSettlement::sum('total_actual_cost_idr');
        }

        $costPerKmIdr = ($totalDist > 0 && $actualCost > 0)
            ? (int) round($actualCost / $totalDist)
            : 0;

        // 6. Incident Resolution SLA (%) & OCR Pending Approval
        $totalExceptions = MovementException::count();
        $resolvedExceptions = MovementException::where('status', 'RESOLVED')->count();
        $incidentResolutionSlaPct = $totalExceptions > 0
            ? round(($resolvedExceptions / $totalExceptions) * 100, 1)
            : 100.0;

        $ocrPendingApproval = MovementOcrSettlement::whereIn('status', ['SUBMITTED', 'CASHIER_VERIFIED'])->count();

        return [
            'dedicated_sla_otif_pct' => $dedicatedSlaOtifPct,
            'fleet_utilization_pct' => $fleetUtilizationPct,
            'green_fleet_pct' => $greenFleetPct,
            'bast_compliance_pct' => $bastCompliancePct,
            'cost_per_km_idr' => $costPerKmIdr,
            'empty_miles_ratio_pct' => $emptyMilesRatioPct,
            'incident_resolution_sla_pct' => $incidentResolutionSlaPct,
            'ocr_pending_approval' => $ocrPendingApproval,
            'total_trailers' => $totalTrailers,
            'active_trailers' => $activeTrailers,
            'ev_trailers' => $evTrailers,
        ];
    }
}
