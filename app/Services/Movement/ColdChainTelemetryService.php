<?php

namespace App\Services\Movement;

use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementTelemetryLog;
use App\Services\Deliveries\TrackingEventService;
use Illuminate\Support\Facades\DB;

class ColdChainTelemetryService
{
    public function __construct(
        private ExceptionEscalationService $exceptionService
    ) {}

    public function record(MovementOrder $order, array $data): MovementTelemetryLog
    {
        return DB::transaction(function () use ($order, $data) {
            $temp = isset($data['temperature_c']) ? (float) $data['temperature_c'] : null;

            $coldShipment = $order->coldChainShipment;
            $attrs = $order->domain_attributes ?? [];

            $minTemp = $coldShipment?->min_temp_c !== null
                ? (float) $coldShipment->min_temp_c
                : (isset($attrs['min_temp_c']) ? (float) $attrs['min_temp_c'] : null);
            $maxTemp = $coldShipment?->max_temp_c !== null
                ? (float) $coldShipment->max_temp_c
                : (isset($attrs['max_temp_c']) ? (float) $attrs['max_temp_c'] : null);

            $isExcursion = false;
            if ($temp !== null) {
                if ($minTemp !== null && $temp < $minTemp) {
                    $isExcursion = true;
                }
                if ($maxTemp !== null && $temp > $maxTemp) {
                    $isExcursion = true;
                }
            }

            $readingStage = $data['reading_stage']
                ?? (in_array($order->lifecycle_status, ['DRAFT', 'APPROVED'], true) ? 'PRE_COOLING' : 'IN_TRANSIT');
            $doorOpen = (bool) ($data['door_open'] ?? false);

            $log = MovementTelemetryLog::create([
                'company_id' => $order->company_id,
                'movement_order_id' => $order->id,
                'sensor_id' => $data['sensor_id'] ?? 'SENSOR-DEFAULT',
                'reading_stage' => $readingStage,
                'temperature_c' => $temp,
                'humidity_pct' => $data['humidity_pct'] ?? null,
                'door_open' => $doorOpen,
                'is_excursion' => $isExcursion,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'recorded_at' => $data['recorded_at'] ?? now(),
            ]);

            if ($isExcursion) {
                $order->update(['condition_status' => 'TEMP_EXCURSION']);

                $this->exceptionService->raise(
                    $order,
                    'TEMP_EXCURSION',
                    'CRITICAL',
                    "Temperature Excursion Terdeteksi ({$temp}°C)",
                    "Suhu aktual {$temp}°C keluar dari batas aman ({$minTemp}°C s/d {$maxTemp}°C).",
                    ['telemetry_log_id' => $log->id, 'temperature_c' => $temp, 'min_temp_c' => $minTemp, 'max_temp_c' => $maxTemp, 'reading_stage' => $readingStage]
                );
            } else {
                TrackingEventService::recordForMovement(
                    movementOrderId: $order->id,
                    eventCode: 'TELEMETRY_PING',
                    title: "Telemetry Normal ({$temp}°C) · {$readingStage}",
                    description: 'Sensor ' . $log->sensor_id . ' merekam kondisi dalam batas aman.',
                    epcisEventType: 'OBJECT',
                    custodianName: $order->current_custodian_name,
                    locationLabel: $order->destination_label,
                    latitude: $log->latitude,
                    longitude: $log->longitude
                );
            }

            if ($doorOpen && $order->lifecycle_status === 'IN_TRANSIT') {
                $this->exceptionService->raise(
                    $order,
                    'DOOR_OPEN_ALERT',
                    'HIGH',
                    'Pintu Reefer Terbuka Saat Perjalanan',
                    "Sensor {$log->sensor_id} mendeteksi pintu kontainer/kabin terbuka saat status IN_TRANSIT.",
                    ['telemetry_log_id' => $log->id, 'reading_stage' => $readingStage]
                );
            }

            $this->syncColdChainShipment($order, $coldShipment, $readingStage, $temp, $isExcursion, $doorOpen);

            return $log;
        });
    }

    private function syncColdChainShipment(
        MovementOrder $order,
        ?ColdChainShipment $coldShipment,
        string $readingStage,
        ?float $temp,
        bool $isExcursion,
        bool $doorOpen
    ): void {
        if (!$coldShipment) {
            $attrs = $order->domain_attributes ?? [];
            $minC = isset($attrs['min_temp_c']) ? (float) $attrs['min_temp_c'] : -22.0;
            $maxC = isset($attrs['max_temp_c']) ? (float) $attrs['max_temp_c'] : -15.0;
            $coldShipment = ColdChainShipment::firstOrCreate(
                ['movement_order_id' => $order->id],
                [
                    'company_id' => $order->company_id,
                    'temp_regime' => $minC < 0 ? 'FROZEN' : ($maxC <= 8 ? 'CHILLED' : 'COOL_ROOM'),
                    'min_temp_c' => $minC,
                    'max_temp_c' => $maxC,
                ]
            );
        }

        $excursionCount = MovementTelemetryLog::where('movement_order_id', $order->id)
            ->where('is_excursion', true)
            ->count();

        $updates = [
            'excursion_count' => $excursionCount,
            'mkt_celsius' => $this->calculateMktCelsius($order),
            'compliance_status' => $excursionCount > 0 ? 'EXCURSION_DETECTED' : 'COMPLIANT',
        ];

        if ($readingStage === 'PRE_COOLING' && !$isExcursion && !$doorOpen) {
            $updates['pre_cooling_passed'] = true;
            $updates['pre_cooling_temp_c'] = $temp;
            $updates['pre_cooling_verified_at'] = now();
        }

        $coldShipment->update($updates);

        // Rekalkulasi Thermal Budget & Stability Score secara otomatis
        app(\App\Services\ColdChain\ThermalBudgetEngine::class)->recalculate($coldShipment);
    }

    /**
     * Mean Kinetic Temperature (MKT) menggunakan rumus Haynes (ΔH = 83.144 kJ/mol, R = 0.0083144 kJ/(mol·K)).
     */
    public function calculateMktCelsius(MovementOrder $order): ?float
    {
        $temps = MovementTelemetryLog::where('movement_order_id', $order->id)
            ->whereNotNull('temperature_c')
            ->pluck('temperature_c')
            ->map(fn ($t) => (float) $t)
            ->values();

        if ($temps->isEmpty()) {
            return null;
        }

        $deltaH = 83.144;
        $r = 0.0083144;
        $factor = $deltaH / $r;

        $sumExp = 0.0;
        foreach ($temps as $tempC) {
            $tempK = $tempC + 273.15;
            if ($tempK <= 0) {
                continue;
            }
            $sumExp += exp(-$factor / $tempK);
        }

        if ($sumExp <= 0) {
            return null;
        }

        $avgExp = $sumExp / $temps->count();
        $mktKelvin = $factor / (-log($avgExp));

        return round($mktKelvin - 273.15, 2);
    }
}
