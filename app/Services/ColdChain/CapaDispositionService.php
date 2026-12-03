<?php

namespace App\Services\ColdChain;

use App\Models\ColdChain\ColdCapaDisposition;
use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementException;
use App\Services\Movement\ErpSyncOutboxService;
use App\Services\Movement\ExceptionEscalationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CapaDispositionService
{
    public function __construct(
        protected ExceptionEscalationService $exceptionService,
        protected ErpSyncOutboxService $outboxService
    ) {}

    /**
     * Mencatat keputusan disposisi QC & tindakan korektif/preventif (CAPA)
     * sesuai standar audit CDOB & HACCP:
     * - RELEASE_WITH_DEVIATION
     * - RE_INSPECT_LAB
     * - QUARANTINE_HOLD
     * - DESTROY_COD (Certificate of Destruction)
     */
    public function recordDisposition(ColdChainShipment $shipment, array $data): ColdCapaDisposition
    {
        $decision = strtoupper(trim((string) ($data['decision'] ?? '')));
        $validDecisions = ['RELEASE_WITH_DEVIATION', 'RE_INSPECT_LAB', 'QUARANTINE_HOLD', 'DESTROY_COD'];

        if (!in_array($decision, $validDecisions, true)) {
            throw new InvalidArgumentException("Keputusan disposisi [{$decision}] tidak valid. Pilihan: " . implode(', ', $validDecisions));
        }

        $rootCauseCategory = strtoupper(trim((string) ($data['root_cause_category'] ?? 'OTHER')));
        $rootCauseDetail = trim((string) ($data['root_cause_detail'] ?? ''));
        $correctiveAction = trim((string) ($data['corrective_action'] ?? ''));
        $preventiveAction = trim((string) ($data['preventive_action'] ?? ''));

        if (mb_strlen($rootCauseDetail) < 5) {
            throw new InvalidArgumentException('Uraian akar masalah (root_cause_detail) wajib diisi minimal 5 karakter.');
        }

        if (mb_strlen($correctiveAction) < 5) {
            throw new InvalidArgumentException('Tindakan korektif (corrective_action) wajib diisi minimal 5 karakter.');
        }

        if (mb_strlen($preventiveAction) < 5) {
            throw new InvalidArgumentException('Tindakan preventif (preventive_action) wajib diisi minimal 5 karakter.');
        }

        return DB::transaction(function () use (
            $shipment,
            $data,
            $decision,
            $rootCauseCategory,
            $rootCauseDetail,
            $correctiveAction,
            $preventiveAction
        ) {
            $disposition = ColdCapaDisposition::create([
                'company_id' => $shipment->company_id,
                'cold_chain_shipment_id' => $shipment->id,
                'cold_recall_campaign_id' => $data['cold_recall_campaign_id'] ?? null,
                'movement_exception_id' => $data['movement_exception_id'] ?? null,
                'decision' => $decision,
                'root_cause_category' => $rootCauseCategory,
                'root_cause_detail' => $rootCauseDetail,
                'corrective_action' => $correctiveAction,
                'preventive_action' => $preventiveAction,
                'disposed_qty' => (float) ($data['disposed_qty'] ?? 0),
                'cod_certificate_number' => null,
                'decided_by' => Auth::id(),
                'decided_at' => now(),
            ]);

            // Eksekusi dampak operasional berdasarkan keputusan disposisi
            switch ($decision) {
                case 'RELEASE_WITH_DEVIATION':
                    $shipment->update([
                        'release_decision' => 'SAFE_TO_RELEASE',
                        'capa_status' => 'CLOSED',
                    ]);

                    // Selesaikan exception terkait jika dilampirkan
                    if (!empty($data['movement_exception_id'])) {
                        $exception = MovementException::find($data['movement_exception_id']);
                        if ($exception && $exception->status !== 'RESOLVED') {
                            $this->exceptionService->resolve($exception, $rootCauseDetail);
                        }
                    }
                    break;

                case 'RE_INSPECT_LAB':
                    $shipment->update([
                        'release_decision' => 'HOLD_FOR_QC',
                        'capa_status' => 'IN_PROGRESS',
                    ]);
                    break;

                case 'QUARANTINE_HOLD':
                    $shipment->update([
                        'release_decision' => 'AUTO_QUARANTINED',
                        'compliance_status' => 'QUARANTINED',
                        'capa_status' => 'IN_PROGRESS',
                    ]);
                    break;

                case 'DESTROY_COD':
                    $codNumber = sprintf(
                        'COD-%s-%04d',
                        now()->format('Ymd'),
                        $disposition->id
                    );

                    $disposition->update([
                        'cod_certificate_number' => $codNumber,
                    ]);

                    $shipment->update([
                        'release_decision' => 'AUTO_QUARANTINED',
                        'compliance_status' => 'QUARANTINED',
                        'capa_status' => 'CLOSED',
                    ]);

                    // Emit outbox write-off ke Inventory V2
                    $this->outboxService->emitGeneric(
                        companyId: $shipment->company_id,
                        eventType: 'cold_chain.stock_written_off_cod',
                        targetErpModule: 'Inventory V2',
                        payload: [
                            'disposition_id' => $disposition->id,
                            'cold_chain_shipment_id' => $shipment->id,
                            'movement_order_id' => $shipment->movement_order_id,
                            'cod_certificate_number' => $codNumber,
                            'disposed_qty' => (float) $disposition->disposed_qty,
                            'decision' => $decision,
                            'root_cause_category' => $rootCauseCategory,
                            'root_cause_detail' => $rootCauseDetail,
                            'corrective_action' => $correctiveAction,
                            'preventive_action' => $preventiveAction,
                            'decided_by' => Auth::id(),
                            'decided_at' => now()->toIso8601String(),
                        ],
                        movementOrderId: $shipment->movement_order_id
                    );
                    break;
            }

            return $disposition->fresh();
        });
    }
}
