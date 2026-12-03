<?php

namespace App\Services\ColdChain;

use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\ColdChain\ColdRecallCampaign;
use App\Models\Movement\MovementOrder;
use Illuminate\Support\Facades\Auth;

class LotGenealogyService
{
    /**
     * Melakukan pelacakan silsilah lot hulu-ke-hilir (backward & forward tracing)
     * terisolasi ketat per active company (BelongsToCompany).
     */
    public function traceLot(string $batchLotNumber): array
    {
        $batchLotNumber = trim($batchLotNumber);

        // 1. Hulu: Cold Storage, Chambers, dan Saldo Stok Lot
        $batches = ColdInventoryBatch::with('chamber')
            ->where('batch_lot_number', $batchLotNumber)
            ->get();

        $totalQtyOnHand = (float) $batches->sum('qty_on_hand');
        $totalQtyReserved = (float) $batches->sum('qty_reserved');
        $chambersList = $batches->map(function ($b) {
            return [
                'batch_id' => $b->id,
                'chamber_id' => $b->cold_chamber_id,
                'chamber_code' => $b->chamber?->code ?? '-',
                'chamber_name' => $b->chamber?->name ?? 'Gudang Utama',
                'temp_regime' => $b->temp_regime,
                'qty_on_hand' => (float) $b->qty_on_hand,
                'qty_reserved' => (float) $b->qty_reserved,
                'qc_status' => $b->qc_status,
                'expired_at' => $b->expired_at?->format('Y-m-d'),
                'coa_number' => $b->coa_number,
            ];
        })->values()->all();

        $firstBatch = $batches->first();
        $skuCode = $firstBatch?->sku_code;
        $skuName = $firstBatch?->sku_name;

        // 2. Tengah: Pengiriman, Armada Reefer, Estafet & Stabilitas Suhu
        $orders = MovementOrder::where(function ($query) use ($batchLotNumber) {
            $query->whereHas('items', function ($q) use ($batchLotNumber) {
                $q->where('batch_lot_number', $batchLotNumber);
            })->orWhereHas('coldBatchAllocations.batch', function ($q) use ($batchLotNumber) {
                $q->where('batch_lot_number', $batchLotNumber);
            });
        })->with([
            'items',
            'coldBatchAllocations.batch.chamber',
            'coldChainShipment.legs',
            'exceptions',
        ])->get();

        $orderSummaries = [];
        $activeShipmentsCount = 0;
        $qtyInTransit = 0.0;
        $qtyCompleted = 0.0;

        foreach ($orders as $order) {
            $shipment = $order->coldChainShipment;
            $orderAllocatedQty = 0.0;

            // Hitung qty spesifik lot ini di dalam order
            foreach ($order->items as $item) {
                if ($item->batch_lot_number === $batchLotNumber) {
                    $orderAllocatedQty += (float) ($item->planned_qty ?? 0);
                }
            }
            foreach ($order->coldBatchAllocations as $alloc) {
                if ($alloc->batch?->batch_lot_number === $batchLotNumber) {
                    $orderAllocatedQty = max($orderAllocatedQty, (float) $alloc->allocated_qty);
                }
            }

            if (in_array($order->lifecycle_status, ['DISPATCHED', 'IN_TRANSIT', 'DEPARTED', 'ARRIVED'])) {
                $activeShipmentsCount++;
            }

            if (in_array($order->lifecycle_status, ['DISPATCHED', 'IN_TRANSIT', 'DEPARTED'])) {
                $qtyInTransit += $orderAllocatedQty;
            } elseif (in_array($order->lifecycle_status, ['ARRIVED', 'COMPLETED', 'DELIVERED'])) {
                $qtyCompleted += $orderAllocatedQty;
            }

            $orderSummaries[] = [
                'order_id' => $order->id,
                'movement_number' => $order->movement_number,
                'lifecycle_status' => $order->lifecycle_status,
                'destination_label' => $order->destination_label,
                'recipient_name' => $order->recipient_name,
                'source_doc_number' => $order->source_doc_number,
                'allocated_qty' => round($orderAllocatedQty, 3),
                'temp_regime' => $shipment?->temp_regime,
                'mkt_celsius' => $shipment?->mkt_celsius,
                'thermal_risk_score' => $shipment?->thermal_risk_score ?? 0,
                'release_decision' => $shipment?->release_decision ?? 'SAFE_TO_RELEASE',
                'compliance_status' => $shipment?->compliance_status ?? 'COMPLIANT',
                'capa_status' => $shipment?->capa_status,
                'legs_count' => count($shipment?->legs ?? []),
                'exceptions_count' => count($order->exceptions ?? []),
            ];
        }

        // 3. Hilir: Agregasi Tujuan, Toko / Penerima & Riwayat Recall
        $uniqueDestinations = $orders->pluck('destination_label')->filter()->unique()->values()->all();
        $uniqueRecipients = $orders->pluck('recipient_name')->filter()->unique()->values()->all();

        $campaigns = ColdRecallCampaign::where('batch_lot_number', $batchLotNumber)
            ->latest()
            ->get();

        return [
            'batch_lot_number' => $batchLotNumber,
            'lot_number' => $batchLotNumber,
            'sku_code' => $skuCode ?? ($orders->first()?->items?->first()?->item_code ?? 'SKU-UNKNOWN'),
            'sku_name' => $skuName ?? ($orders->first()?->items?->first()?->item_name ?? 'Cold Cargo Item'),
            'batches' => $batches,
            'orders' => $orders,
            'order_summaries' => $orderSummaries,
            'destinations' => $uniqueDestinations,
            'recipients' => $uniqueRecipients,
            'hulu' => [
                'batches' => $chambersList,
                'total_qty_on_hand' => round($totalQtyOnHand, 3),
                'total_qty_reserved' => round($totalQtyReserved, 3),
                'chambers_count' => count(array_unique(array_column($chambersList, 'chamber_id'))),
            ],
            'tengah' => [
                'orders' => $orderSummaries,
                'total_orders' => count($orders),
                'active_shipments_count' => $activeShipmentsCount,
            ],
            'hilir' => [
                'destinations' => $uniqueDestinations,
                'recipients' => $uniqueRecipients,
                'qty_warehouse' => round($totalQtyOnHand, 3),
                'qty_in_transit' => round($qtyInTransit, 3),
                'qty_completed' => round($qtyCompleted, 3),
                'campaigns' => $campaigns,
            ],
            'campaigns' => $campaigns,
        ];
    }
}
