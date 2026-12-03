<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementException;
use App\Models\Movement\MovementItem;
use App\Models\Movement\MovementOrder;
use Carbon\Carbon;

class WarehouseKpiService
{
    public function calculateForActiveCompany(?Carbon $from = null, ?Carbon $to = null): array
    {
        $ordersQuery = MovementOrder::where('domain_category', 'WAREHOUSE_DIST');
        if ($from) {
            $ordersQuery->where('created_at', '>=', $from);
        }
        if ($to) {
            $ordersQuery->where('created_at', '<=', $to);
        }
        $orders = $ordersQuery->get();
        $orderIds = $orders->pluck('id');

        $totalOrders = $orders->count();
        $openExceptions = MovementException::whereIn('movement_order_id', $orderIds)
            ->where('status', 'OPEN')
            ->count();
        $discrepancyCount = $orders->where('resolution_status', 'DISCREPANCY')->count();

        $perfectOrderRate = $totalOrders > 0
            ? round((max(0, $totalOrders - $openExceptions - $discrepancyCount) / $totalOrders) * 100, 1)
            : 100.0;

        $orderFillRate = $totalOrders > 0
            ? round((max(0, $totalOrders - $discrepancyCount) / $totalOrders) * 100, 1)
            : 100.0;

        $itemsQuery = MovementItem::whereHas('order', function ($q) use ($from, $to) {
            $q->where('domain_category', 'WAREHOUSE_DIST');
            if ($from) {
                $q->where('created_at', '>=', $from);
            }
            if ($to) {
                $q->where('created_at', '<=', $to);
            }
        });
        $dispatchedQty = (float) $itemsQuery->sum('dispatched_qty');
        $shortageQty = (float) $itemsQuery->sum('shortage_qty');
        $pickingAccuracy = $dispatchedQty > 0
            ? round((max(0, $dispatchedQty - $shortageQty) / $dispatchedQty) * 100, 1)
            : 100.0;

        // 1. Dock to Stock Hours: putaway_completed_at - actual_arrival_at (fallback to completed_at)
        $dockToStockOrders = $orders->filter(function ($ord) {
            return $ord->actual_arrival_at && ($ord->putaway_completed_at || $ord->completed_at);
        });

        $dockToStockHours = null;
        if ($dockToStockOrders->isNotEmpty()) {
            $totalHours = $dockToStockOrders->sum(function ($ord) {
                $end = $ord->putaway_completed_at ?: $ord->completed_at;
                return max(0, Carbon::parse($ord->actual_arrival_at)->diffInMinutes(Carbon::parse($end)) / 60);
            });
            $dockToStockHours = round($totalHours / $dockToStockOrders->count(), 1);
        }

        // 2. Waiting Time Min: loading_start_at - origin_gate_in_at AND unloading_start_at - dest_gate_in_at
        $waitingDurations = [];
        foreach ($orders as $ord) {
            if ($ord->loading_start_at && $ord->origin_gate_in_at) {
                $waitingDurations[] = max(0, Carbon::parse($ord->origin_gate_in_at)->diffInMinutes(Carbon::parse($ord->loading_start_at)));
            }
            if ($ord->unloading_start_at && $ord->dest_gate_in_at) {
                $waitingDurations[] = max(0, Carbon::parse($ord->dest_gate_in_at)->diffInMinutes(Carbon::parse($ord->unloading_start_at)));
            }
        }
        $waitingTimeMin = !empty($waitingDurations) ? (int) round(array_sum($waitingDurations) / count($waitingDurations)) : null;

        return [
            'perfect_order_rate' => $perfectOrderRate,
            'picking_accuracy' => $pickingAccuracy,
            'dock_to_stock_hours' => $dockToStockHours,
            'order_fill_rate' => $orderFillRate,
            'reconciliation_discrepancy' => $discrepancyCount,
            'waiting_time_min' => $waitingTimeMin,
        ];
    }
}
