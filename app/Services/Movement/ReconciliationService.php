<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementItem;
use App\Models\Movement\MovementOrder;
use App\Services\Deliveries\TrackingEventService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReconciliationService
{
    public function __construct(
        private ExceptionEscalationService $exceptionService,
        private ErpSyncOutboxService $outboxService
    ) {}

    /**
     * 3-Event Stock Conservation Reconciliation:
     * dispatched_qty == received_good_qty + received_damaged_qty + shortage_qty + remaining_transit_qty
     */
    public function reconcile(MovementOrder $order, array $itemReconciliations): MovementOrder
    {
        return DB::transaction(function () use ($order, $itemReconciliations) {
            $hasDiscrepancy = false;
            $hasDamage = false;

            foreach ($itemReconciliations as $row) {
                /** @var MovementItem $item */
                $item = MovementItem::where('movement_order_id', $order->id)->findOrFail($row['item_id']);

                $dispatched = (float) ($row['dispatched_qty'] ?? $item->dispatched_qty);
                $good = (float) ($row['received_good_qty'] ?? 0);
                $damaged = (float) ($row['received_damaged_qty'] ?? 0);
                $shortage = (float) ($row['shortage_qty'] ?? 0);
                $remaining = (float) ($row['remaining_transit_qty'] ?? 0);

                $accounted = $good + $damaged + $shortage + $remaining;
                if (abs($dispatched - $accounted) > 0.001) {
                    throw new InvalidArgumentException(
                        "Konservasi kuantitas gagal pada {$item->item_code}: dispatched ({$dispatched}) harus sama dengan good + damaged + shortage + transit ({$accounted})."
                    );
                }

                $item->update([
                    'dispatched_qty' => $dispatched,
                    'received_good_qty' => $good,
                    'received_damaged_qty' => $damaged,
                    'shortage_qty' => $shortage,
                    'loss_cause_code' => $damaged > 0 ? ($row['loss_cause_code'] ?? $item->loss_cause_code ?? 'UNKNOWN') : null,
                    'condition_after' => $damaged > 0 ? 'DAMAGED' : 'GOOD',
                ]);

                if ($shortage > 0) {
                    $hasDiscrepancy = true;
                    $this->exceptionService->raise(
                        $order,
                        'SHORTAGE',
                        'HIGH',
                        "Selisih Kurang (Shortage) pada {$item->item_code}",
                        "Dikirim {$dispatched} {$item->uom}, diterima baik {$good}, kurang {$shortage}.",
                        ['item_id' => $item->id, 'shortage_qty' => $shortage]
                    );
                }

                if ($damaged > 0) {
                    $hasDamage = true;
                    $hasDiscrepancy = true;
                    $this->exceptionService->raise(
                        $order,
                        'DAMAGE',
                        'HIGH',
                        "Kerusakan Barang pada {$item->item_code}",
                        "Sebanyak {$damaged} {$item->uom} diterima dalam kondisi rusak.",
                        ['item_id' => $item->id, 'received_damaged_qty' => $damaged]
                    );
                }
            }

            $order->update([
                'lifecycle_status' => 'RECONCILED',
                'condition_status' => $hasDamage ? 'DAMAGED' : $order->condition_status,
                'resolution_status' => $hasDiscrepancy ? 'DISCREPANCY' : 'BALANCED',
            ]);

            TrackingEventService::recordForMovement(
                movementOrderId: $order->id,
                eventCode: 'STOCK_RECONCILED',
                title: $hasDiscrepancy ? 'Rekonsiliasi Selesai (Dengan Selisih)' : 'Rekonsiliasi Stok Seimbang (Balanced)',
                description: 'Hasil rekonsiliasi 3-event: ' . ($hasDiscrepancy ? 'DISCREPANCY' : 'BALANCED'),
                epcisEventType: 'TRANSACTION',
                custodianName: $order->current_custodian_name,
                locationLabel: $order->destination_label
            );

            $this->outboxService->emit(
                $order->fresh('profile'),
                'movement.reconciled',
                'Inventory V2',
                ['resolution_status' => $order->resolution_status]
            );

            return $order->fresh(['items', 'exceptions', 'outboxEvents']);
        });
    }
}
