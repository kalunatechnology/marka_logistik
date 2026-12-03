<?php

namespace App\Services\ColdChain;

use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\ColdChain\ColdRecallCampaign;
use App\Models\Movement\MovementOrder;
use App\Services\Movement\ErpSyncOutboxService;
use App\Services\Movement\ExceptionEscalationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ColdRecallEngine
{
    public function __construct(
        protected ExceptionEscalationService $exceptionService,
        protected ErpSyncOutboxService $outboxService
    ) {}

    /**
     * Mengeksekusi penarikan lot/batch 1-klik (1-Click Cold Recall Radar):
     * 1. Mengubah seluruh ColdInventoryBatch ke 'RECALLED' (otomatis memblokir FEFO engine).
     * 2. Mengkarantina seluruh MovementOrder aktif yang membawa lot tersebut ke AUTO_QUARANTINED.
     * 3. Membuat exception PRODUCT_RECALL (CRITICAL).
     * 4. Mencatat ColdRecallCampaign dan emit outbox event 'cold_chain.lot_recalled'.
     */
    public function initiateRecall(string $batchLotNumber, string $severity, string $reason): ColdRecallCampaign
    {
        $batchLotNumber = trim($batchLotNumber);
        $severity = strtoupper(trim($severity));
        $reason = trim($reason);

        if (empty($batchLotNumber)) {
            throw new InvalidArgumentException('Nomor batch/lot wajib diisi untuk inisiasi penarikan.');
        }

        if (empty($reason)) {
            throw new InvalidArgumentException('Alasan penarikan produk (reason) wajib diisi.');
        }

        return DB::transaction(function () use ($batchLotNumber, $severity, $reason) {
            // 1. Ambil & kunci seluruh batch di gudang untuk lot ini
            $batches = ColdInventoryBatch::where('batch_lot_number', $batchLotNumber)->get();

            foreach ($batches as $batch) {
                $batch->update(['qc_status' => 'RECALLED']);
            }

            // 2. Ambil seluruh MovementOrder yang membawa lot ini
            $orders = MovementOrder::where(function ($query) use ($batchLotNumber) {
                $query->whereHas('items', function ($q) use ($batchLotNumber) {
                    $q->where('batch_lot_number', $batchLotNumber);
                })->orWhereHas('coldBatchAllocations.batch', function ($q) use ($batchLotNumber) {
                    $q->where('batch_lot_number', $batchLotNumber);
                });
            })->with(['coldChainShipment', 'exceptions'])->get();

            foreach ($orders as $order) {
                // Update cold chain shipment ke status karantina ketat
                if ($order->coldChainShipment) {
                    $order->coldChainShipment->update([
                        'release_decision' => 'AUTO_QUARANTINED',
                        'compliance_status' => 'QUARANTINED',
                        'capa_status' => 'REQUIRED',
                    ]);
                }

                // Jika order belum selesai/batal, buat exception recall kritis
                if ($order->lifecycle_status !== 'CANCELLED') {
                    $hasActiveRecall = $order->exceptions
                        ->where('exception_type', 'PRODUCT_RECALL')
                        ->where('status', '!=', 'RESOLVED')
                        ->isNotEmpty();

                    if (!$hasActiveRecall) {
                        $this->exceptionService->raise(
                            order: $order,
                            exceptionType: 'PRODUCT_RECALL',
                            severity: 'CRITICAL',
                            title: "Instruksi Penarikan Produk: Batch {$batchLotNumber}",
                            description: "Instruksi penarikan serentak ({$severity}): {$reason}",
                            metadata: [
                                'batch_lot_number' => $batchLotNumber,
                                'severity' => $severity,
                                'reason' => $reason,
                            ]
                        );
                    }
                }
            }

            // 3. Hitung dampak kuantitas & lokasi
            $affectedChambersCount = $batches->pluck('cold_chamber_id')->filter()->unique()->count();
            $affectedOrdersCount = $orders->count();
            $totalWarehouseQty = (float) $batches->sum('qty_on_hand');
            $totalOrdersQty = 0.0;
            foreach ($orders as $ord) {
                foreach ($ord->items as $it) {
                    if ($it->batch_lot_number === $batchLotNumber) {
                        $totalOrdersQty += (float) ($it->planned_qty ?? 0);
                    }
                }
            }
            $totalAffectedQty = $totalWarehouseQty + $totalOrdersQty;

            $skuCode = $batches->first()?->sku_code ?? $orders->first()?->items?->first()?->item_code;
            $companyId = $batches->first()?->company_id ?? $orders->first()?->company_id ?? Auth::user()?->company_id;

            $recallCode = sprintf('RCL-%s-%03d', now()->format('Ymd'), mt_rand(100, 999));

            // Buat record kampanye penarikan
            $campaign = ColdRecallCampaign::create([
                'company_id' => $companyId,
                'recall_code' => $recallCode,
                'batch_lot_number' => $batchLotNumber,
                'sku_code' => $skuCode,
                'severity' => $severity,
                'reason' => $reason,
                'status' => 'ACTIVE',
                'affected_chambers_count' => $affectedChambersCount,
                'affected_orders_count' => $affectedOrdersCount,
                'total_affected_qty' => round($totalAffectedQty, 3),
                'initiated_by' => Auth::id(),
            ]);

            // 4. Emit outbox event ke Inventory V2
            $this->outboxService->emitGeneric(
                companyId: (int) $companyId,
                eventType: 'cold_chain.lot_recalled',
                targetErpModule: 'Inventory V2',
                payload: [
                    'recall_campaign_id' => $campaign->id,
                    'recall_code' => $campaign->recall_code,
                    'batch_lot_number' => $batchLotNumber,
                    'sku_code' => $skuCode,
                    'severity' => $severity,
                    'reason' => $reason,
                    'affected_chambers_count' => $affectedChambersCount,
                    'affected_orders_count' => $affectedOrdersCount,
                    'affected_batch_ids' => $batches->pluck('id')->all(),
                    'affected_order_ids' => $orders->pluck('id')->all(),
                    'total_affected_qty' => round($totalAffectedQty, 3),
                    'initiated_by' => Auth::id(),
                ],
                movementOrderId: $orders->first()?->id
            );

            return $campaign;
        });
    }
}
