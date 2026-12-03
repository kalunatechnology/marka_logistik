<?php

namespace App\Services\ColdChain;

use App\Models\ColdChain\ReeferCompartment;
use InvalidArgumentException;

class ReeferCalibrationGuard
{
    /**
     * Memvalidasi 3 syarat keras kesiapan kompartemen reefer sebelum diizinkan berangkat (DISPATCHED):
     * 1. Kesesuaian rezim suhu (cegah FROZEN masuk CHILLED).
     * 2. Keberadaan sensor IoT aktif.
     * 3. Sertifikat kalibrasi sensor belum kedaluwarsa (Standar BPOM CDOB).
     */
    public function assertReadyForDispatch(int $reeferCompartmentId, string $requiredTempRegime): void
    {
        /** @var ReeferCompartment $compartment */
        $compartment = ReeferCompartment::with('sensor')->findOrFail($reeferCompartmentId);

        // 1. Validasi kesesuaian rezim suhu
        if (strtoupper($compartment->temp_regime) !== strtoupper($requiredTempRegime)) {
            throw new InvalidArgumentException(
                "Inkompatibilitas Rezim Suhu: Kompartemen {$compartment->compartment_code} disetel untuk {$compartment->temp_regime}, tidak dapat memuat muatan bertipe {$requiredTempRegime}."
            );
        }

        // 2. Validasi keberadaan sensor IoT
        $sensor = $compartment->sensor;
        if (!$sensor || !$sensor->is_active) {
            throw new InvalidArgumentException(
                "Blokir CDOB: Kompartemen {$compartment->compartment_code} tidak memiliki sensor IoT aktif yang terpasang."
            );
        }

        // 3. Validasi sertifikat kalibrasi belum kedaluwarsa
        if ($sensor->calibration_due_at && $sensor->calibration_due_at->isPast()) {
            throw new InvalidArgumentException(
                'Blokir CDOB: Sertifikat kalibrasi sensor kompartemen telah kedaluwarsa.'
            );
        }
    }
}
