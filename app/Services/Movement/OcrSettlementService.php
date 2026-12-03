<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementDocument;
use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OcrSettlementService
{
    public function __construct(
        private ErpSyncOutboxService $outboxService
    ) {}

    public function submitActualCosts(MovementOrder $order, array $data): MovementOcrSettlement
    {
        $fuel = (float) ($data['actual_fuel_idr'] ?? 0);
        $toll = (float) ($data['actual_toll_idr'] ?? 0);
        $other = (float) ($data['actual_other_idr'] ?? 0);
        $demurrage = (float) ($data['demurrage_detention_idr'] ?? 0);
        $total = $fuel + $toll + $other + $demurrage;

        return MovementOcrSettlement::updateOrCreate(
            ['movement_order_id' => $order->id],
            [
                'company_id' => $order->company_id,
                'spm_number' => $data['spm_number'] ?? $order->source_doc_number,
                'voucher_allowance_idr' => (float) ($data['voucher_allowance_idr'] ?? $order->budget_cost_idr ?? 0),
                'actual_fuel_idr' => $fuel,
                'actual_toll_idr' => $toll,
                'actual_other_idr' => $other,
                'demurrage_detention_idr' => $demurrage,
                'total_actual_cost_idr' => $total,
                'status' => 'SUBMITTED',
            ]
        );
    }

    public function verifyByCashier(MovementOcrSettlement $ocr): MovementOcrSettlement
    {
        $order = $ocr->order;
        $hasVerifiedPod = $order->pod_verified_at !== null
            || MovementDocument::where('movement_order_id', $order->id)
                ->whereIn('document_type', ['EPOD', 'POD'])
                ->where('status', 'VERIFIED')
                ->exists();

        if (!$hasVerifiedPod) {
            throw new InvalidArgumentException(
                'Verifikasi kasir ditolak: POD/e-POD belum terverifikasi (pod_verified_at masih kosong).'
            );
        }

        $ocr->update([
            'status' => 'CASHIER_VERIFIED',
            'cashier_verified_by' => Auth::id(),
            'cashier_verified_at' => now(),
        ]);

        return $ocr->fresh();
    }

    public function approveByArAndInvoice(MovementOcrSettlement $ocr, string $invoiceNumber): MovementOcrSettlement
    {
        if ($ocr->status !== 'CASHIER_VERIFIED') {
            throw new InvalidArgumentException(
                'Approval AR & Invoice ditolak: OCR Settlement harus berstatus CASHIER_VERIFIED terlebih dahulu.'
            );
        }

        return DB::transaction(function () use ($ocr, $invoiceNumber) {
            $ocr->update([
                'status' => 'INVOICED',
                'ar_approved_by' => Auth::id(),
                'ar_approved_at' => now(),
                'invoice_number' => $invoiceNumber,
            ]);

            $ocr->order->update([
                'actual_cost_idr' => $ocr->total_actual_cost_idr,
            ]);

            $this->outboxService->emit(
                $ocr->order->fresh('profile'),
                'movement.ocr_invoiced',
                'Finance AR',
                [
                    'ocr_settlement_id' => $ocr->id,
                    'invoice_number' => $invoiceNumber,
                    'total_actual_cost_idr' => $ocr->total_actual_cost_idr,
                ]
            );

            return $ocr->fresh();
        });
    }
}
