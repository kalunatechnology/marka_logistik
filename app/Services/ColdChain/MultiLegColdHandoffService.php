<?php

namespace App\Services\ColdChain;

use App\Models\ColdChain\ColdShipmentLeg;
use App\Models\Movement\ColdChainShipment;
use App\Services\Movement\ColdChainTelemetryService;
use App\Services\Movement\ExceptionEscalationService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MultiLegColdHandoffService
{
    public function __construct(
        private ReeferCalibrationGuard $calibrationGuard,
        private ColdChainTelemetryService $telemetryService,
        private ExceptionEscalationService $exceptionService,
        private ThermalBudgetEngine $thermalBudgetEngine
    ) {}

    /**
     * Merencanakan rantai estafet multi-leg (First-Mile -> Linehaul -> Cross-Dock -> Last-Mile).
     */
    public function planLegs(ColdChainShipment $shipment, array $legs): Collection
    {
        return DB::transaction(function () use ($shipment, $legs) {
            // Hapus leg eksisting yang masih berstatus PLANNED jika di-replan
            $shipment->legs()->where('status', 'PLANNED')->delete();

            $createdLegs = collect();
            $seq = 1;

            foreach ($legs as $legData) {
                $compartmentId = $legData['reefer_compartment_id'] ?? null;

                if ($compartmentId) {
                    $this->calibrationGuard->assertReadyForDispatch((int) $compartmentId, $shipment->temp_regime);
                }

                $created = ColdShipmentLeg::create([
                    'company_id' => $shipment->company_id,
                    'cold_chain_shipment_id' => $shipment->id,
                    'leg_sequence' => $seq++,
                    'leg_type' => $legData['leg_type'] ?? 'LINEHAUL',
                    'origin_label' => $legData['origin_label'] ?? $shipment->order?->origin_label,
                    'destination_label' => $legData['destination_label'] ?? $shipment->order?->destination_label,
                    'reefer_compartment_id' => $compartmentId,
                    'target_chamber_id' => $legData['target_chamber_id'] ?? null,
                    'status' => 'PLANNED',
                ]);

                $createdLegs->push($created);
            }

            return $createdLegs;
        });
    }

    /**
     * Memulai proses handoff di dock / hub (menjalankan thermal exposure timer).
     */
    public function startHubHandoff(ColdShipmentLeg $leg): ColdShipmentLeg
    {
        $leg->update([
            'status' => 'AT_HUB_HANDOFF',
            'handoff_start_at' => now(),
        ]);

        return $leg->fresh();
    }

    /**
     * Menyelesaikan handoff dock: mencatat suhu serah terima, menghitung menit paparan,
     * mendeteksi Thermal Shock (> 20 menit), serta mengaktifkan leg berikutnya jika ada.
     */
    public function completeHubHandoff(
        ColdShipmentLeg $leg,
        float $handoffTempC,
        ?int $nextCompartmentId = null
    ): ColdShipmentLeg {
        $currentLeg = ColdShipmentLeg::findOrFail($leg->id);
        $shipment = $currentLeg->shipment;
        $order = $shipment?->order;

        // 1. Validasi leg berikutnya terlebih dahulu jika ada target kompartemen
        $nextLeg = ColdShipmentLeg::where('cold_chain_shipment_id', $currentLeg->cold_chain_shipment_id)
            ->where('leg_sequence', $currentLeg->leg_sequence + 1)
            ->first();

        $targetCompId = $nextCompartmentId ?? $nextLeg?->reefer_compartment_id;
        if ($nextLeg && $targetCompId) {
            $this->calibrationGuard->assertReadyForDispatch((int) $targetCompId, $shipment->temp_regime);
        }

        return DB::transaction(function () use ($currentLeg, $shipment, $order, $nextLeg, $targetCompId, $handoffTempC) {
            $end = now();
            $start = $currentLeg->handoff_start_at ?? $end;
            $diffMinutes = round(Carbon::parse($start)->diffInSeconds(Carbon::parse($end)) / 60.0, 2);

            $currentLeg->update([
                'status' => 'COMPLETED',
                'handoff_end_at' => $end,
                'thermal_exposure_min' => $diffMinutes,
                'handoff_temp_c' => $handoffTempC,
            ]);

            // Catat log telemetri serah terima suhu
            if ($order) {
                $this->telemetryService->record($order, [
                    'temperature_c' => $handoffTempC,
                    'reading_stage' => 'UNLOADING',
                    'notes' => "Serah terima estafet leg {$currentLeg->leg_sequence} ({$currentLeg->leg_type}) di {$currentLeg->destination_label}",
                ]);

                // Thermal Shock Rule: Jika waktu bongkar/muat di dock melebihi 20 menit
                if ($diffMinutes > 20.0) {
                    $this->exceptionService->raise(
                        $order,
                        'DOCK_THERMAL_SHOCK',
                        'HIGH',
                        "Dock Thermal Shock Terdeteksi ({$diffMinutes} Menit)",
                        "Muatan terpapar di dock selama {$diffMinutes} menit (batas aman toleransi transfer dock <= 20 menit) di {$currentLeg->destination_label}.",
                        [
                            'leg_id' => $currentLeg->id,
                            'leg_sequence' => $currentLeg->leg_sequence,
                            'thermal_exposure_min' => $diffMinutes,
                            'handoff_temp_c' => $handoffTempC,
                        ]
                    );
                }
            }

            // Aktifkan leg berikutnya jika ada
            if ($nextLeg) {
                if ($targetCompId) {
                    $nextLeg->reefer_compartment_id = $targetCompId;
                }
                $nextLeg->status = 'IN_TRANSIT';
                $nextLeg->save();
            }

            // Rekalkulasi stabilitas termal
            if ($shipment) {
                $this->thermalBudgetEngine->recalculate($shipment);
            }

            return $currentLeg->fresh();
        });
    }
}
