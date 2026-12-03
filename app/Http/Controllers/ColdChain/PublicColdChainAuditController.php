<?php

namespace App\Http\Controllers\ColdChain;

use App\Http\Controllers\Controller;
use App\Models\Movement\ColdChainShipment;
use App\Services\ColdChain\ColdChainAuditPortalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PublicColdChainAuditController extends Controller
{
    public function __construct(
        protected ColdChainAuditPortalService $auditService
    ) {}

    /**
     * Tampilan Portal Audit Publik untuk Klien & Inspektur CDOB / BPOM.
     */
    public function show(string $token): View
    {
        $shipment = ColdChainShipment::withoutGlobalScopes()
            ->where('public_audit_token', $token)
            ->first();

        if (!$shipment) {
            abort(404, 'Data sertifikat suhu rantai dingin tidak ditemukan.');
        }

        if ($shipment->public_audit_expires_at && $shipment->public_audit_expires_at->isPast()) {
            abort(410, 'Tautan audit suhu telah kedaluwarsa.');
        }

        $companyId = $shipment->company_id;

        $shipment->load([
            'company:id,name,code',
            'order' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId),
            'order.profile',
            'order.items' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId),
            'order.telemetryLogs' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId)->orderBy('recorded_at'),
            'legs' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId)->orderBy('leg_sequence'),
            'capaDispositions' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId)->latest('decided_at'),
        ]);

        $isIntegrityValid = $this->auditService->verifyIntegrity($shipment);

        $order = $shipment->order;
        $telemetryLogs = $order ? $order->telemetryLogs : collect();

        // Siapkan titik koordinat SVG kurva suhu
        $chartData = $this->prepareSvgChartData($shipment, $telemetryLogs);

        return view('reports.public_cold_audit_portal', [
            'shipment' => $shipment,
            'order' => $order,
            'telemetryLogs' => $telemetryLogs,
            'isIntegrityValid' => $isIntegrityValid,
            'chartData' => $chartData,
        ]);
    }

    /**
     * Tampilan Dokumen Sertifikat Resmi CDOB / HACCP untuk Cetak / PDF.
     */
    public function certificate(string $token): View
    {
        $shipment = ColdChainShipment::withoutGlobalScopes()
            ->where('public_audit_token', $token)
            ->first();

        if (!$shipment) {
            abort(404, 'Data sertifikat suhu rantai dingin tidak ditemukan.');
        }

        if ($shipment->public_audit_expires_at && $shipment->public_audit_expires_at->isPast()) {
            abort(410, 'Tautan audit suhu telah kedaluwarsa.');
        }

        $companyId = $shipment->company_id;

        $shipment->load([
            'company:id,name,code',
            'order' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId),
            'order.profile',
            'order.items' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId),
            'order.telemetryLogs' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId)->orderBy('recorded_at'),
            'legs' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId)->orderBy('leg_sequence'),
            'capaDispositions' => fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId)->latest('decided_at'),
        ]);

        $isIntegrityValid = $this->auditService->verifyIntegrity($shipment);
        $order = $shipment->order;
        $telemetryLogs = $order ? $order->telemetryLogs : collect();
        $chartData = $this->prepareSvgChartData($shipment, $telemetryLogs);

        return view('reports.cold_chain_certificate', [
            'shipment' => $shipment,
            'order' => $order,
            'telemetryLogs' => $telemetryLogs,
            'isIntegrityValid' => $isIntegrityValid,
            'chartData' => $chartData,
            'verificationUrl' => url("/cold-audit/{$token}"),
        ]);
    }

    /**
     * Membentuk koordinat poligon zona aman dan polyline kurva suhu SVG.
     */
    protected function prepareSvgChartData(ColdChainShipment $shipment, $telemetryLogs): array
    {
        $minTarget = (float) ($shipment->min_temp_c ?? 2.0);
        $maxTarget = (float) ($shipment->max_temp_c ?? 8.0);

        if ($telemetryLogs->isEmpty()) {
            return [
                'hasData' => false,
                'minTarget' => $minTarget,
                'maxTarget' => $maxTarget,
                'safeBand' => null,
                'polylinePoints' => '',
                'points' => [],
            ];
        }

        $temperatures = $telemetryLogs->pluck('temperature_c')->map(fn ($v) => (float) $v);
        $yMinData = min($temperatures->min(), $minTarget - 2);
        $yMaxData = max($temperatures->max(), $maxTarget + 2);
        $yRange = max(1.0, $yMaxData - $yMinData);

        $width = 720;
        $height = 200;
        $padding = 30;

        $usableWidth = $width - ($padding * 2);
        $usableHeight = $height - ($padding * 2);

        $mapY = function ($temp) use ($yMinData, $yRange, $usableHeight, $padding) {
            $normalized = ($temp - $yMinData) / $yRange;
            return round($padding + (1 - $normalized) * $usableHeight, 1);
        };

        $safeYTop = $mapY($maxTarget);
        $safeYBottom = $mapY($minTarget);
        $safeHeight = abs($safeYBottom - $safeYTop);

        $count = $telemetryLogs->count();
        $stepX = $count > 1 ? $usableWidth / ($count - 1) : $usableWidth;

        $points = [];
        $svgPoints = [];

        foreach ($telemetryLogs->values() as $index => $log) {
            $x = round($padding + ($index * $stepX), 1);
            $y = $mapY((float) $log->temperature_c);
            $isExcursion = (bool) $log->is_excursion;

            $points[] = [
                'x' => $x,
                'y' => $y,
                'temp' => (float) $log->temperature_c,
                'is_excursion' => $isExcursion,
                'time' => $log->recorded_at ? $log->recorded_at->format('H:i') : '-',
            ];

            $svgPoints[] = "{$x},{$y}";
        }

        return [
            'hasData' => true,
            'width' => $width,
            'height' => $height,
            'minTarget' => $minTarget,
            'maxTarget' => $maxTarget,
            'yMinData' => round($yMinData, 1),
            'yMaxData' => round($yMaxData, 1),
            'safeBand' => [
                'x' => $padding,
                'y' => min($safeYTop, $safeYBottom),
                'width' => $usableWidth,
                'height' => max(4, $safeHeight),
            ],
            'polylinePoints' => implode(' ', $svgPoints),
            'points' => $points,
        ];
    }
}
