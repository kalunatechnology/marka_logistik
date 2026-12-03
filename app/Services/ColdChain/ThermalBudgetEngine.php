<?php

namespace App\Services\ColdChain;

use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementException;
use App\Models\Movement\MovementTelemetryLog;
use App\Services\Movement\ExceptionEscalationService;
use Carbon\Carbon;

class ThermalBudgetEngine
{
    public function __construct(
        private ExceptionEscalationService $exceptionService
    ) {}

    public function recalculate(ColdChainShipment $shipment): ColdChainShipment
    {
        $logs = MovementTelemetryLog::where('movement_order_id', $shipment->movement_order_id)
            ->whereNotNull('temperature_c')
            ->orderBy('recorded_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($logs->isEmpty()) {
            $shipment->update([
                'cumulative_excursion_min' => 0,
                'degree_minutes_exposure' => 0,
                'thermal_risk_score' => 0,
                'release_decision' => 'PENDING',
            ]);
            return $shipment->fresh();
        }

        $minTemp = (float) $shipment->min_temp_c;
        $maxTemp = (float) $shipment->max_temp_c;
        $budgetMin = (int) ($shipment->max_excursion_budget_min ?: 30);

        $cumulativeExcursionMin = 0.0;
        $degreeMinutesExposure = 0.0;
        $doorOpenInTransitCount = 0;

        for ($i = 0; $i < $logs->count(); $i++) {
            $current = $logs[$i];
            $tempC = (float) $current->temperature_c;

            if ($current->door_open && $current->reading_stage === 'IN_TRANSIT') {
                $doorOpenInTransitCount++;
            }

            // Hitung interval waktu delta_t (menit)
            if ($i === 0) {
                // Log pertama default 5 menit estimasi sampling awal
                $deltaMinutes = 5.0;
            } else {
                $prev = $logs[$i - 1];
                $diffSec = Carbon::parse($prev->recorded_at)->diffInSeconds(Carbon::parse($current->recorded_at));
                $deltaMinutes = round($diffSec / 60.0, 2);
                // Batasi maksimal 60 menit per gap agar pembacaan realistis
                $deltaMinutes = min(60.0, max(0.5, $deltaMinutes));
            }

            // Hitung deviasi delta_T
            $deltaT = 0.0;
            if ($tempC < $minTemp) {
                $deltaT = $minTemp - $tempC;
            } elseif ($tempC > $maxTemp) {
                $deltaT = $tempC - $maxTemp;
            }

            if ($deltaT > 0) {
                $cumulativeExcursionMin += $deltaMinutes;
                $degreeMinutesExposure += ($deltaT * $deltaMinutes);
            }
        }

        // Ambil akumulasi waktu thermal exposure di dock / hub dari legs
        $totalDockShockExposureMin = (float) $shipment->legs()->sum('thermal_exposure_min');

        // Hitung Thermal Risk Score (0 - 100)
        // 50% dari rasio kumulatif menit deviasi vs budget
        $part1 = min(50.0, ($cumulativeExcursionMin / max(1.0, (float) $budgetMin)) * 50.0);
        // 30% dari degree minutes exposure (skala referensi 150 °C·menit)
        $part2 = min(30.0, ($degreeMinutesExposure / 150.0) * 30.0);
        // 20% dari pintu terbuka in-transit dan paparan dock
        $part3 = min(20.0, ($doorOpenInTransitCount * 5.0) + ($totalDockShockExposureMin * 0.5));

        $riskScore = (int) round(min(100.0, $part1 + $part2 + $part3));

        // Keputusan Pelepasan (Release Decision)
        if ($riskScore >= 70 || $cumulativeExcursionMin > $budgetMin) {
            $decision = 'AUTO_QUARANTINED';
        } elseif ($riskScore < 30 && $cumulativeExcursionMin == 0.0) {
            $decision = 'SAFE_TO_RELEASE';
        } else {
            $decision = 'HOLD_FOR_QC';
        }

        $updates = [
            'cumulative_excursion_min' => round($cumulativeExcursionMin, 2),
            'degree_minutes_exposure' => round($degreeMinutesExposure, 2),
            'thermal_risk_score' => $riskScore,
            'release_decision' => $decision,
        ];

        if ($decision === 'AUTO_QUARANTINED') {
            $updates['compliance_status'] = 'QUARANTINED';
            $updates['capa_status'] = 'REQUIRED';

            // Naikkan exception THERMAL_BUDGET_BREACHED sekali per order
            $order = $shipment->order;
            if ($order) {
                $order->update(['condition_status' => 'TEMP_EXCURSION']);

                $exists = MovementException::where('movement_order_id', $order->id)
                    ->where('exception_type', 'THERMAL_BUDGET_BREACHED')
                    ->exists();

                if (!$exists) {
                    $this->exceptionService->raise(
                        $order,
                        'THERMAL_BUDGET_BREACHED',
                        'CRITICAL',
                        "Thermal Budget Terlampaui ({$updates['cumulative_excursion_min']}m / maks {$budgetMin}m)",
                        "Stabilitas termal muatan pangan terancam (Risk Score: {$riskScore}/100, Degree-Minutes: {$updates['degree_minutes_exposure']} °C·min). Muatan di-quarantine secara otomatis.",
                        [
                            'cumulative_excursion_min' => $updates['cumulative_excursion_min'],
                            'max_excursion_budget_min' => $budgetMin,
                            'degree_minutes_exposure' => $updates['degree_minutes_exposure'],
                            'thermal_risk_score' => $riskScore,
                        ]
                    );
                }
            }
        }

        $shipment->update($updates);

        return $shipment->fresh();
    }
}
