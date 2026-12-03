<?php

namespace App\Services\ColdChain;

use App\Models\ColdChain\ColdBatchAllocation;
use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\Movement\MovementOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FefoAllocationEngine
{
    /**
     * Merekomendasikan batch FEFO (First Expired, First Out) optimal untuk SKU & kuantitas yang diminta.
     */
    public function suggestFefoBatches(string $skuCode, float $requestedQty, string $tempRegime): array
    {
        $today = now()->startOfDay();

        $batches = ColdInventoryBatch::where('sku_code', $skuCode)
            ->where('temp_regime', $tempRegime)
            ->where('qc_status', 'RELEASED')
            ->where('expired_at', '>', $today)
            ->whereRaw('(qty_on_hand - qty_reserved) > 0')
            ->orderBy('expired_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $remainingNeed = $requestedQty;
        $suggestions = [];
        $totalAllocatable = 0.0;

        foreach ($batches as $batch) {
            $available = (float) ($batch->qty_on_hand - $batch->qty_reserved);
            if ($available <= 0) {
                continue;
            }

            $take = min($remainingNeed, $available);
            $daysLeft = (int) $today->diffInDays(Carbon::parse($batch->expired_at)->startOfDay(), false);

            $suggestions[] = [
                'batch_id' => $batch->id,
                'batch_lot_number' => $batch->batch_lot_number,
                'sku_code' => $batch->sku_code,
                'sku_name' => $batch->sku_name,
                'uom' => $batch->uom,
                'chamber_code' => $batch->chamber?->code,
                'expired_at' => $batch->expired_at->format('Y-m-d'),
                'days_until_expiration' => $daysLeft,
                'is_near_expiry' => $daysLeft < 14,
                'available_qty' => $available,
                'allocated_qty' => round($take, 3),
            ];

            $totalAllocatable += $take;
            $remainingNeed -= $take;

            if ($remainingNeed <= 0) {
                break;
            }
        }

        return [
            'sku_code' => $skuCode,
            'requested_qty' => $requestedQty,
            'allocated_total_qty' => round($totalAllocatable, 3),
            'shortage_qty' => round(max(0.0, $remainingNeed), 3),
            'is_fully_satisfied' => $remainingNeed <= 0,
            'batches' => $suggestions,
        ];
    }

    /**
     * Mengalokasikan batch ke Movement Order, mendeteksi jika terjadi pelanggaran FEFO.
     */
    public function allocateToOrder(MovementOrder $order, array $allocations): void
    {
        DB::transaction(function () use ($order, $allocations) {
            $today = now()->startOfDay();

            foreach ($allocations as $alloc) {
                $batchId = $alloc['batch_id'] ?? null;
                $qty = (float) ($alloc['allocated_qty'] ?? 0);
                $compartmentId = $alloc['reefer_compartment_id'] ?? null;
                $overrideReason = trim((string) ($alloc['override_reason'] ?? ''));

                if (!$batchId || $qty <= 0) {
                    continue;
                }

                /** @var ColdInventoryBatch $batch */
                $batch = ColdInventoryBatch::where('id', $batchId)->lockForUpdate()->firstOrFail();

                $available = (float) ($batch->qty_on_hand - $batch->qty_reserved);
                if ($qty > $available) {
                    throw new InvalidArgumentException("Kuantitas alokasi ({$qty}) melebihi stok tersedia ({$available}) pada batch {$batch->batch_lot_number}.");
                }

                // Cek apakah ada batch lain dengan expired_at lebih awal yang belum dialokasikan secara penuh
                $earlierAvailableBatch = ColdInventoryBatch::where('sku_code', $batch->sku_code)
                    ->where('temp_regime', $batch->temp_regime)
                    ->where('qc_status', 'RELEASED')
                    ->where('expired_at', '>', $today)
                    ->where('expired_at', '<', $batch->expired_at)
                    ->whereRaw('(qty_on_hand - qty_reserved) > 0')
                    ->exists();

                $isFefoOptimal = !$earlierAvailableBatch;

                if (!$isFefoOptimal && mb_strlen($overrideReason) < 5) {
                    throw new InvalidArgumentException("Alokasi melanggar urutan FEFO (ada batch {$batch->sku_code} lain dengan kedaluwarsa lebih dekat). Alasan override (override_reason) wajib diisi minimal 5 karakter.");
                }

                // Simpan alokasi batch
                ColdBatchAllocation::create([
                    'company_id' => $order->company_id,
                    'movement_order_id' => $order->id,
                    'cold_inventory_batch_id' => $batch->id,
                    'reefer_compartment_id' => $compartmentId,
                    'allocated_qty' => $qty,
                    'is_fefo_optimal' => $isFefoOptimal,
                    'override_reason' => !$isFefoOptimal ? $overrideReason : null,
                    'allocated_by' => Auth::id(),
                ]);

                // Update reservasi stok
                $batch->increment('qty_reserved', $qty);
            }
        });
    }
}
