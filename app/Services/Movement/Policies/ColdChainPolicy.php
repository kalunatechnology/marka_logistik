<?php

namespace App\Services\Movement\Policies;

use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementCustodyLog;
use App\Models\Movement\MovementDocument;
use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\Movement\MovementTelemetryLog;
use App\Services\Movement\ColdChainTelemetryService;
use App\Services\Movement\ErpSyncOutboxService;
use Carbon\Carbon;
use InvalidArgumentException;

class ColdChainPolicy implements MovementDomainPolicyInterface
{
    public function __construct(
        private ColdChainTelemetryService $telemetryService,
        private ErpSyncOutboxService $outboxService
    ) {}

    public function domainCategory(): string
    {
        return 'COLD_CHAIN_FOOD';
    }

    public function validateOrderCreation(MovementProfile $profile, array $data): void
    {
        if ($profile->code === 'PRODUCT_RECALL_DISPOSAL') {
            return;
        }

        $attrs = $data['domain_attributes'] ?? [];
        if (
            !isset($attrs['min_temp_c'])
            || !isset($attrs['max_temp_c'])
            || !is_numeric($attrs['min_temp_c'])
            || !is_numeric($attrs['max_temp_c'])
        ) {
            throw new InvalidArgumentException('Profil Cold Chain wajib mengisi batas suhu min_temp_c dan max_temp_c.');
        }

        if ((float) $attrs['min_temp_c'] >= (float) $attrs['max_temp_c']) {
            throw new InvalidArgumentException('Batas suhu minimum (min_temp_c) harus lebih kecil dari batas suhu maksimum (max_temp_c).');
        }

        foreach ($data['items'] ?? [] as $itemRow) {
            if (!empty($itemRow['expired_at']) && Carbon::parse($itemRow['expired_at'])->isPast()) {
                throw new InvalidArgumentException(
                    "Item {$itemRow['item_code']} sudah melewati tanggal kedaluwarsa (expired_at) dan ditolak oleh aturan FEFO."
                );
            }

            $fefoCompliant = array_key_exists('fefo_compliant', $itemRow) ? (bool) $itemRow['fefo_compliant'] : true;
            if (!$fefoCompliant && empty(trim((string) ($itemRow['fefo_override_reason'] ?? '')))) {
                throw new InvalidArgumentException(
                    "Item {$itemRow['item_code']} melanggar urutan FEFO dan wajib mengisi alasan override (fefo_override_reason)."
                );
            }
        }
    }

    public function afterOrderCreated(MovementOrder $order, array $data): void
    {
        $attrs = $data['domain_attributes'] ?? [];
        $minC = isset($attrs['min_temp_c']) ? (float) $attrs['min_temp_c'] : -22.0;
        $maxC = isset($attrs['max_temp_c']) ? (float) $attrs['max_temp_c'] : -15.0;
        $regime = $minC < 0 ? 'FROZEN' : ($maxC <= 8 ? 'CHILLED' : 'COOL_ROOM');

        ColdChainShipment::updateOrCreate(
            ['movement_order_id' => $order->id],
            [
                'company_id' => $order->company_id,
                'temp_regime' => $attrs['temp_regime'] ?? $regime,
                'min_temp_c' => $minC,
                'max_temp_c' => $maxC,
                'pre_cooling_passed' => false,
                'excursion_count' => 0,
                'compliance_status' => 'UNASSESSED',
            ]
        );
    }

    public function validateBeforeTransition(MovementOrder $order, string $targetStatus, array $context = []): void
    {
        $profile = $order->profile;

        if ($targetStatus === 'DISPATCHED') {
            $coldShipment = $order->coldChainShipment;
            $preCoolingLog = MovementTelemetryLog::where('movement_order_id', $order->id)
                ->where('reading_stage', 'PRE_COOLING')
                ->where('is_excursion', false)
                ->where('door_open', false)
                ->where('recorded_at', '>=', now()->subHours(4))
                ->latest('recorded_at')
                ->latest('id')
                ->first();

            if (!$coldShipment?->pre_cooling_passed || !$preCoolingLog) {
                throw new InvalidArgumentException(
                    'Pre-cooling gate gagal: wajib ada log PRE_COOLING dalam 4 jam terakhir dengan suhu aman dan pintu tertutup sebelum DISPATCHED.'
                );
            }

            // Validasi Reefer Compartment & Kalibrasi Sensor Sensor CDOB
            $allocations = $order->coldBatchAllocations()->whereNotNull('reefer_compartment_id')->get();
            if ($allocations->isNotEmpty()) {
                $guard = app(\App\Services\ColdChain\ReeferCalibrationGuard::class);
                $requiredRegime = $coldShipment?->temp_regime ?? 'FROZEN';
                foreach ($allocations as $alloc) {
                    $guard->assertReadyForDispatch((int) $alloc->reefer_compartment_id, $requiredRegime);
                }
            }
        }

        if ($targetStatus === 'COMPLETED') {
            $unresolvedColdException = MovementException::where('movement_order_id', $order->id)
                ->whereIn('exception_type', ['TEMP_EXCURSION', 'DOOR_OPEN_ALERT'])
                ->where(function ($q) {
                    $q->where('status', '!=', 'RESOLVED')
                        ->orWhereNull('resolved_at');
                })
                ->exists();

            if ($unresolvedColdException) {
                throw new InvalidArgumentException(
                    'Order Cold Chain tidak dapat diselesaikan karena masih ada exception suhu/pintu yang belum RESOLVED.'
                );
            }

            if ($profile?->requires_stock_reconciliation && !in_array($order->lifecycle_status, ['RECONCILED', 'DISPOSED'], true)) {
                throw new InvalidArgumentException('Profil ini mewajibkan rekonsiliasi stok sebelum status COMPLETED.');
            }

            if ($profile?->requires_quarantine_grading && $order->lifecycle_status !== 'DISPOSED') {
                throw new InvalidArgumentException('Profil Recall mewajibkan proses karantina, grading, dan disposisi sebelum COMPLETED.');
            }

            if ($profile?->requires_custody_bast && $order->custodyLogs()->count() === 0) {
                throw new InvalidArgumentException('Profil ini mewajibkan minimal satu log serah terima kustodi (e-POD) sebelum COMPLETED.');
            }
        }
    }

    public function afterCustodyHandoff(MovementOrder $order, MovementCustodyLog $log, array $data): void
    {
        $coldShipment = $order->coldChainShipment;
        $hasTemp = array_key_exists('delivery_temp_c', $data) && $data['delivery_temp_c'] !== null && $data['delivery_temp_c'] !== '';
        $hasSeal = array_key_exists('seal_intact', $data) && $data['seal_intact'] !== null;

        if ($coldShipment && ($hasTemp || $hasSeal)) {
            $coldShipment->update([
                'delivery_temp_c' => $hasTemp ? (float) $data['delivery_temp_c'] : $coldShipment->delivery_temp_c,
                'seal_intact' => $hasSeal ? (bool) $data['seal_intact'] : $coldShipment->seal_intact,
            ]);
        }

        if ($hasTemp) {
            $this->telemetryService->record($order, [
                'sensor_id' => 'EPOD-HANDHELD',
                'reading_stage' => 'EPOD_HANDOFF',
                'temperature_c' => (float) $data['delivery_temp_c'],
                'door_open' => (bool) ($data['door_open'] ?? false),
            ]);
        }

        if (in_array($log->handoff_type, ['BAST', 'EPOD'], true)) {
            MovementDocument::firstOrCreate(
                [
                    'company_id' => $order->company_id,
                    'movement_order_id' => $order->id,
                    'document_type' => $log->handoff_type,
                ],
                [
                    'document_number' => $log->handoff_type . '-' . $order->movement_number,
                    'status' => 'VERIFIED',
                    'verified_at' => now(),
                    'metadata' => ['custody_log_id' => $log->id],
                ]
            );
        }

        if ($log->handoff_type === 'EPOD') {
            $order->update(['pod_verified_at' => now()]);
            $this->outboxService->emit(
                $order->fresh('profile'),
                'movement.epod_completed',
                'Inventory V2',
                ['custody_log_id' => $log->id]
            );
        }
    }
}
