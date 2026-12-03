<?php

namespace App\Services\Movement\Policies;

use App\Models\Movement\MovementCustodyLog;
use App\Models\Movement\MovementDocument;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Services\Movement\ErpSyncOutboxService;
use InvalidArgumentException;

class WarehouseDistPolicy implements MovementDomainPolicyInterface
{
    public function __construct(
        private ErpSyncOutboxService $outboxService
    ) {}

    public function domainCategory(): string
    {
        return 'WAREHOUSE_DIST';
    }

    public function validateOrderCreation(MovementProfile $profile, array $data): void
    {
        if ($profile->requires_temperature_monitoring) {
            throw new InvalidArgumentException(
                "Profil Cold Chain ({$profile->code}) tidak dapat dibuat melalui jalur Gudang & Distribusi Ritel."
            );
        }
    }

    public function afterOrderCreated(MovementOrder $order, array $data): void
    {
        // Warehouse orders do not require additional 1-to-1 domain table initialization.
    }

    public function validateBeforeTransition(MovementOrder $order, string $targetStatus, array $context = []): void
    {
        if ($targetStatus === 'COMPLETED') {
            if (!in_array($order->lifecycle_status, ['RECONCILED', 'DISPOSED'], true)) {
                throw new InvalidArgumentException('Order Gudang & Distribusi wajib melalui rekonsiliasi stok 3-event (RECONCILED) sebelum COMPLETED.');
            }

            if (!$order->putaway_completed_at) {
                $order->update(['putaway_completed_at' => now()]);
            }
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
