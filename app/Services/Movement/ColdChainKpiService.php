<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementException;
use App\Models\Movement\MovementItem;
use App\Models\Movement\MovementOrder;
use Carbon\Carbon;

class ColdChainKpiService
{
    public function calculateForActiveCompany(): array
    {
        $coldOrdersQuery = MovementOrder::whereHas('profile', function ($q) {
            $q->where('requires_temperature_monitoring', true);
        });

        $totalColdOrders = (clone $coldOrdersQuery)->count();

        $ordersWithLogsQuery = (clone $coldOrdersQuery)->whereHas('telemetryLogs');
        $ordersWithLogsCount = (clone $ordersWithLogsQuery)->count();

        $compliantOrdersCount = (clone $ordersWithLogsQuery)
            ->whereDoesntHave('telemetryLogs', function ($q) {
                $q->where('is_excursion', true);
            })
            ->count();

        $tempCompliancePct = $ordersWithLogsCount > 0
            ? round(($compliantOrdersCount / $ordersWithLogsCount) * 100, 1)
            : 100.0;

        $recordCoveragePct = $totalColdOrders > 0
            ? round(($ordersWithLogsCount / $totalColdOrders) * 100, 1)
            : 0.0;

        $intervenedExcursions = MovementException::where('exception_type', 'TEMP_EXCURSION')
            ->whereNotNull('first_intervention_at')
            ->whereHas('order.profile', function ($q) {
                $q->where('requires_temperature_monitoring', true);
            })
            ->get(['created_at', 'first_intervention_at']);

        $excursionResponseMin = 0.0;
        if ($intervenedExcursions->isNotEmpty()) {
            $totalMinutes = $intervenedExcursions->sum(function ($exc) {
                return max(0, Carbon::parse($exc->created_at)->diffInSeconds(Carbon::parse($exc->first_intervention_at)) / 60);
            });
            $excursionResponseMin = round($totalMinutes / $intervenedExcursions->count(), 1);
        }

        $coldItemsBase = fn () => MovementItem::whereHas('order.profile', function ($q) {
            $q->where('requires_temperature_monitoring', true);
        });

        $totalExpirableItems = $coldItemsBase()->whereNotNull('expired_at')->count();
        $fefoCompliantItems = $coldItemsBase()
            ->whereNotNull('expired_at')
            ->where('fefo_compliant', true)
            ->count();

        $fefoCompliancePct = $totalExpirableItems > 0
            ? round(($fefoCompliantItems / $totalExpirableItems) * 100, 1)
            : 100.0;

        $dispatchedQty = (float) $coldItemsBase()->sum('dispatched_qty');
        $coldSpoilageQty = (float) $coldItemsBase()
            ->whereIn('loss_cause_code', ['TEMP_EXCURSION', 'EXPIRED_SHELF_LIFE'])
            ->sum('received_damaged_qty');

        $spoilageLossPct = $dispatchedQty > 0
            ? round(($coldSpoilageQty / $dispatchedQty) * 100, 2)
            : 0.0;

        $expiringBatches = $coldItemsBase()
            ->whereNotNull('expired_at')
            ->whereBetween('expired_at', [now()->startOfDay(), now()->addDays(30)->endOfDay()])
            ->count();

        return [
            'temp_compliance_pct' => $tempCompliancePct,
            'record_coverage_pct' => $recordCoveragePct,
            'excursion_response_min' => $excursionResponseMin,
            'fefo_compliance_pct' => $fefoCompliancePct,
            'spoilage_loss_pct' => $spoilageLossPct,
            'expiring_batches' => $expiringBatches,
        ];
    }
}
