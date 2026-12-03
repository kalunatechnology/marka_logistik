<?php

namespace App\Http\Controllers\Movement;

use App\Http\Controllers\AdminBaseController;
use App\Models\Movement\MovementOrder;
use App\Services\Company\CompanyExperienceResolver;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryReportController extends AdminBaseController
{
    public function export(Request $request): StreamedResponse
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $blueprintCode = $experience['blueprint_code'] ?? 'APP_3PL_UNIVERSAL';
        $range = $request->input('range', '30d');

        $days = match ($range) {
            '7d' => 7,
            '90d' => 90,
            default => 30,
        };
        $from = now()->subDays($days)->startOfDay();

        $domainCategory = match ($blueprintCode) {
            'APP_COLD_CHAIN_FOOD' => 'COLD_CHAIN_FOOD',
            'APP_WAREHOUSE_DIST' => 'WAREHOUSE_DIST',
            'APP_CORPORATE_ASSET' => 'CORPORATE_ASSET',
            default => 'THREE_PL_UNIVERSAL',
        };

        $orders = MovementOrder::with(['profile', 'items', 'coldChainShipment', 'ocrSettlement', 'telemetryLogs'])
            ->where(function ($q) use ($domainCategory) {
                $q->where('domain_category', $domainCategory)
                    ->orWhereNull('domain_category');
            })
            ->where('created_at', '>=', $from)
            ->orderByDesc('id')
            ->get();

        $filename = strtolower($blueprintCode) . '_audit_report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($blueprintCode, $orders) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            if ($blueprintCode === 'APP_COLD_CHAIN_FOOD') {
                fputcsv($handle, [
                    'Movement Number',
                    'Origin',
                    'Destination',
                    'Temp Regime',
                    'Target Range (°C)',
                    'Pre-Cooling (°C)',
                    'Min/Max/MKT (°C)',
                    'Delivery Temp (°C)',
                    'Seal Intact',
                    'Excursion Count',
                    'Compliance Status',
                    'FEFO Compliant',
                    'Spoilage Cause',
                ]);

                foreach ($orders as $ord) {
                    $cc = $ord->coldChainShipment;
                    $temps = $ord->telemetryLogs->pluck('temperature_c')->filter(fn ($v) => $v !== null)->map(fn ($v) => (float) $v);
                    $minStr = $temps->isNotEmpty() ? round($temps->min(), 1) : '-';
                    $maxStr = $temps->isNotEmpty() ? round($temps->max(), 1) : '-';
                    $mktStr = $cc?->mkt_celsius !== null ? $cc->mkt_celsius : '-';
                    $fefoAllOk = $ord->items->every(fn ($i) => (bool) ($i->fefo_compliant ?? true));
                    $spoilageCauses = $ord->items->pluck('loss_cause_code')->filter()->unique()->implode(', ');

                    fputcsv($handle, [
                        $ord->movement_number,
                        $ord->origin_label,
                        $ord->destination_label,
                        $cc?->temp_regime ?? 'FROZEN',
                        ($cc?->min_temp_c ?? '-') . ' s/d ' . ($cc?->max_temp_c ?? '-'),
                        $cc?->pre_cooling_temp_c ?? '-',
                        "{$minStr} / {$maxStr} / {$mktStr}",
                        $cc?->delivery_temp_c ?? '-',
                        $cc?->seal_intact === null ? '-' : ($cc->seal_intact ? 'YES' : 'NO'),
                        $cc?->excursion_count ?? 0,
                        $cc?->compliance_status ?? 'UNASSESSED',
                        $fefoAllOk ? 'YES' : 'NO',
                        $spoilageCauses ?: '-',
                    ]);
                }
            } elseif ($blueprintCode === 'APP_WAREHOUSE_DIST') {
                fputcsv($handle, [
                    'Movement Number',
                    'STO/DO',
                    'Origin',
                    'Destination',
                    'Waiting Time (Min)',
                    'Dock-to-Stock (Jam)',
                    'Dispatched Qty',
                    'Good Qty',
                    'Damaged Qty',
                    'Shortage Qty',
                    'Resolution Status',
                ]);

                foreach ($orders as $ord) {
                    $waitMin = ($ord->dest_gate_in_at && $ord->unloading_start_at)
                        ? round(Carbon::parse($ord->dest_gate_in_at)->diffInMinutes(Carbon::parse($ord->unloading_start_at)), 1)
                        : 0;
                    $dockHours = ($ord->actual_arrival_at && $ord->putaway_completed_at)
                        ? round(Carbon::parse($ord->actual_arrival_at)->diffInMinutes(Carbon::parse($ord->putaway_completed_at)) / 60, 2)
                        : 0;

                    fputcsv($handle, [
                        $ord->movement_number,
                        ($ord->source_doc_type ?: 'STO') . ' ' . ($ord->source_doc_number ?: '-'),
                        $ord->origin_label,
                        $ord->destination_label,
                        $waitMin,
                        $dockHours,
                        (float) $ord->items->sum('dispatched_qty'),
                        (float) $ord->items->sum('received_good_qty'),
                        (float) $ord->items->sum('received_damaged_qty'),
                        (float) $ord->items->sum('shortage_qty'),
                        $ord->resolution_status,
                    ]);
                }
            } elseif ($blueprintCode === 'APP_CORPORATE_ASSET') {
                fputcsv($handle, [
                    'Movement Number',
                    'Profil Dedicated / BAST',
                    'Origin',
                    'Destination',
                    'Lifecycle Status',
                    'Resolution Status',
                    'Actual Distance (KM)',
                    'Empty Miles (KM)',
                    'Actual Cost (IDR)',
                    'Cost per KM (IDR)',
                ]);

                foreach ($orders as $ord) {
                    $actualDist = (float) ($ord->actual_distance_km ?? 0);
                    $emptyDist = (float) ($ord->empty_distance_km ?? 0);
                    $totalDist = $actualDist + $emptyDist;
                    $actualCost = (float) ($ord->actual_cost_idr ?? 0);
                    if ($actualCost <= 0 && $ord->ocrSettlement) {
                        $actualCost = (float) ($ord->ocrSettlement->total_actual_cost_idr ?? 0);
                    }
                    $costPerKm = ($totalDist > 0 && $actualCost > 0) ? (int) round($actualCost / $totalDist) : 0;

                    fputcsv($handle, [
                        $ord->movement_number,
                        $ord->profile?->name ?? $ord->profile?->code ?? '-',
                        $ord->origin_label,
                        $ord->destination_label,
                        $ord->lifecycle_status,
                        $ord->resolution_status,
                        $actualDist,
                        $emptyDist,
                        $actualCost,
                        $costPerKm,
                    ]);
                }
            } else {
                fputcsv($handle, [
                    'Movement Number',
                    'SPM/Source Doc',
                    'Container No',
                    'EIR No',
                    'Origin',
                    'Destination',
                    'Actual Distance (km)',
                    'Empty Miles (km)',
                    'Turnaround (Min)',
                    'OCR Status',
                    'Actual Cost (IDR)',
                    'Cost/km (IDR)',
                    'Invoice No',
                    'OTIF Status',
                ]);

                foreach ($orders as $ord) {
                    $ocr = $ord->ocrSettlement;
                    $turnaround = ($ord->origin_gate_in_at && $ord->actual_dispatch_at)
                        ? round(Carbon::parse($ord->origin_gate_in_at)->diffInMinutes(Carbon::parse($ord->actual_dispatch_at)), 1)
                        : 0;
                    $dist = (float) ($ord->actual_distance_km ?? 0);
                    $cost = (float) ($ocr?->total_actual_cost_idr ?? $ord->actual_cost_idr ?? 0);
                    $costPerKm = $dist > 0 ? round($cost / $dist, 0) : 0;
                    $otifOk = $ord->resolution_status !== 'DISCREPANCY'
                        && (!$ord->planned_arrival_at || !$ord->actual_arrival_at || Carbon::parse($ord->actual_arrival_at)->lte(Carbon::parse($ord->planned_arrival_at)));

                    fputcsv($handle, [
                        $ord->movement_number,
                        ($ord->source_doc_type ?: 'SPM') . ' ' . ($ord->source_doc_number ?: '-'),
                        $ord->container_number ?: '-',
                        $ord->eir_number ?: '-',
                        $ord->origin_label,
                        $ord->destination_label,
                        $dist,
                        (float) ($ord->empty_distance_km ?? 0),
                        $turnaround,
                        $ocr?->status ?? 'NONE',
                        $cost,
                        $costPerKm,
                        $ocr?->invoice_number ?: '-',
                        $otifOk ? 'OTIF' : 'LATE/DISCREPANCY',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
