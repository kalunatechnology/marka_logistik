<?php

namespace App\Services\ColdChain;

use App\Models\ColdChain\ColdChamber;

class ColdChamberMonitoringService
{
    /**
     * Mencatat pembacaan suhu & kelembaban ruang penyimpanan dingin serta memperbarui status anomali.
     */
    public function recordChamberReading(ColdChamber $chamber, float $tempC, ?float $humidityPct = null): ColdChamber
    {
        $status = 'NORMAL';

        // EXCURSION jika suhu di luar batas target
        if ($tempC < $chamber->target_min_c || $tempC > $chamber->target_max_c) {
            $status = 'EXCURSION';
        }
        // WARNING jika berada di tepi toleransi 1.0°C dari batas
        elseif (($tempC - $chamber->target_min_c) <= 1.0 || ($chamber->target_max_c - $tempC) <= 1.0) {
            $status = 'WARNING';
        }

        $chamber->update([
            'current_temp_c' => $tempC,
            'current_humidity_pct' => $humidityPct ?? $chamber->current_humidity_pct,
            'status' => $status,
            'last_ping_at' => now(),
        ]);

        return $chamber->fresh();
    }
}
