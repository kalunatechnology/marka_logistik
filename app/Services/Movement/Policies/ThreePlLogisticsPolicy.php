<?php

namespace App\Services\Movement\Policies;

use App\Models\Movement\MovementCustodyLog;
use App\Models\Movement\MovementDocument;
use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Services\Movement\ErpSyncOutboxService;
use InvalidArgumentException;

class ThreePlLogisticsPolicy implements MovementDomainPolicyInterface
{
    public function __construct(
        private ErpSyncOutboxService $outboxService
    ) {}

    public function domainCategory(): string
    {
        return 'THREE_PL_UNIVERSAL';
    }

    public function validateOrderCreation(MovementProfile $profile, array $data): void
    {
        if ($profile->requires_temperature_monitoring) {
            throw new InvalidArgumentException(
                "Profil Cold Chain ({$profile->code}) tidak dapat dibuat melalui jalur Logistik Umum 3PL."
            );
        }
    }

    public function afterOrderCreated(MovementOrder $order, array $data): void
    {
        if (strtoupper((string) ($order->source_doc_type ?? '')) === 'SPM' || !empty($data['budget_cost_idr'])) {
            MovementOcrSettlement::firstOrCreate(
                ['movement_order_id' => $order->id],
                [
                    'company_id' => $order->company_id,
                    'spm_number' => $order->source_doc_number,
                    'voucher_allowance_idr' => (float) ($data['budget_cost_idr'] ?? 0),
                    'status' => 'DRAFT',
                ]
            );
        }
    }

    public function validateBeforeTransition(MovementOrder $order, string $targetStatus, array $context = []): void
    {
        if ($targetStatus !== 'COMPLETED') {
            return;
        }

        $profile = $order->profile;

        if ($profile?->requires_stock_reconciliation && !in_array($order->lifecycle_status, ['RECONCILED', 'DISPOSED'], true)) {
            throw new InvalidArgumentException('Profil ini mewajibkan rekonsiliasi stok sebelum status COMPLETED.');
        }

        if ($profile?->requires_quarantine_grading && $order->lifecycle_status !== 'DISPOSED') {
            throw new InvalidArgumentException('Profil RMA mewajibkan proses karantina, grading, dan disposisi sebelum COMPLETED.');
        }

        if ($profile?->requires_custody_bast && $order->custodyLogs()->count() === 0) {
            throw new InvalidArgumentException('Profil ini mewajibkan minimal satu log serah terima kustodi (BAST/ePOD) sebelum COMPLETED.');
        }
    }

    public function afterCustodyHandoff(MovementOrder $order, MovementCustodyLog $log, array $data): void
    {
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
