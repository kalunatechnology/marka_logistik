<?php

namespace App\Services\ColdChain;

use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementTelemetryLog;
use Illuminate\Support\Str;

class ColdChainAuditPortalService
{
    /**
     * Membentuk sidik jari kriptografis (SHA-256) atas data telemetri, rezim suhu,
     * MKT, dan catatan deviasi pengiriman rantai dingin.
     */
    public function computeIntegrityHash(ColdChainShipment $shipment): string
    {
        $logsCount = MovementTelemetryLog::withoutGlobalScopes()
            ->where('company_id', $shipment->company_id)
            ->where('movement_order_id', $shipment->movement_order_id)
            ->count();

        $canonical = sprintf(
            'ORDER:%d|REGIME:%s|MIN:%.2f|MAX:%.2f|MKT:%.2f|EXC_COUNT:%d|EXC_MIN:%.2f|LOGS_COUNT:%d',
            $shipment->movement_order_id,
            $shipment->temp_regime,
            (float) ($shipment->min_temp_c ?? 0),
            (float) ($shipment->max_temp_c ?? 0),
            (float) ($shipment->mkt_celsius ?? 0),
            (int) ($shipment->excursion_count ?? 0),
            (float) ($shipment->cumulative_excursion_min ?? 0),
            $logsCount
        );

        return hash('sha256', $canonical);
    }

    /**
     * Menerbitkan token akses audit publik, nomor sertifikat CDOB, masa berlaku,
     * serta sidik jari integritas data SHA-256.
     */
    public function publishAuditPortal(ColdChainShipment $shipment, int $validDays = 30): ColdChainShipment
    {
        $token = $shipment->public_audit_token ?: Str::random(48);
        $expiresAt = now()->addDays($validDays);

        $certificateNumber = $shipment->certificate_number;
        if (empty($certificateNumber)) {
            $certificateNumber = sprintf(
                'CDOB-%s-%04d',
                now()->format('Ymd'),
                $shipment->movement_order_id
            );
        }

        $hash = $this->computeIntegrityHash($shipment);

        $shipment->update([
            'public_audit_token' => $token,
            'public_audit_expires_at' => $expiresAt,
            'certificate_number' => $certificateNumber,
            'audit_hash_sha256' => $hash,
        ]);

        return $shipment->fresh();
    }

    /**
     * Memvalidasi apakah data telemetri kargo belum dimanipulasi sejak sertifikat diterbitkan.
     */
    public function verifyIntegrity(ColdChainShipment $shipment): bool
    {
        if (empty($shipment->audit_hash_sha256)) {
            return false;
        }

        $currentHash = $this->computeIntegrityHash($shipment);

        return hash_equals($shipment->audit_hash_sha256, $currentHash);
    }
}
