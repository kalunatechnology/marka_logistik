<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementOrder;
use App\Services\Deliveries\TrackingEventService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DispositionService
{
    public function __construct(
        private ErpSyncOutboxService $outboxService
    ) {}

    public function quarantineAndGrade(MovementOrder $order, string $grade, ?string $notes = null): MovementOrder
    {
        return DB::transaction(function () use ($order, $grade, $notes) {
            $attrs = $order->domain_attributes ?? [];
            $attrs['rma_quarantined'] = true;
            $attrs['rma_grade'] = strtoupper($grade);
            $attrs['rma_grading_notes'] = $notes;
            $attrs['rma_graded_at'] = now()->toIso8601String();

            $order->update([
                'lifecycle_status' => 'GRADED',
                'condition_status' => strtoupper($grade) === 'GRADE_A' ? 'NORMAL' : 'QUARANTINE_HOLD',
                'domain_attributes' => $attrs,
            ]);

            TrackingEventService::recordForMovement(
                movementOrderId: $order->id,
                eventCode: 'RMA_GRADED',
                title: 'Karantina & Grading Kondisi: ' . strtoupper($grade),
                description: $notes,
                epcisEventType: 'TRANSFORMATION',
                custodianName: $order->current_custodian_name,
                locationLabel: $order->destination_label
            );

            return $order->fresh();
        });
    }

    public function dispose(MovementOrder $order, string $disposition, ?string $notes = null): MovementOrder
    {
        $profile = $order->profile;
        $disposition = strtoupper($disposition);

        if ($profile?->requires_quarantine_grading) {
            $attrs = $order->domain_attributes ?? [];
            if (empty($attrs['rma_quarantined']) || empty($attrs['rma_grade'])) {
                throw new InvalidArgumentException(
                    'Profil ini mewajibkan karantina & grading kondisi terlebih dahulu sebelum disposisi akhir.'
                );
            }
        }

        $allowed = $profile?->allowed_dispositions ?? ['RESTOCK', 'REPAIR', 'LIQUIDATE', 'SCRAP'];
        if (!empty($allowed) && !in_array($disposition, $allowed, true)) {
            throw new InvalidArgumentException("Disposisi '{$disposition}' tidak diizinkan oleh profil {$profile?->code}.");
        }

        return DB::transaction(function () use ($order, $disposition, $notes) {
            $attrs = $order->domain_attributes ?? [];
            $attrs['final_disposition'] = $disposition;
            $attrs['disposition_notes'] = $notes;
            $attrs['disposed_at'] = now()->toIso8601String();

            $order->update([
                'lifecycle_status' => 'DISPOSED',
                'resolution_status' => 'DISPOSED_' . $disposition,
                'domain_attributes' => $attrs,
            ]);

            TrackingEventService::recordForMovement(
                movementOrderId: $order->id,
                eventCode: 'RMA_DISPOSED',
                title: 'Disposisi Akhir Ditetapkan: ' . $disposition,
                description: $notes,
                epcisEventType: 'TRANSFORMATION',
                custodianName: $order->current_custodian_name,
                locationLabel: $order->destination_label
            );

            $this->outboxService->emit(
                $order->fresh('profile'),
                'movement.rma_disposed',
                'Inventory V2',
                ['disposition' => $disposition, 'grade' => $attrs['rma_grade'] ?? null]
            );

            return $order->fresh();
        });
    }
}
