<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementCustodyLog;
use App\Models\Movement\MovementOrder;
use App\Services\Deliveries\TrackingEventService;
use App\Services\Movement\Policies\MovementDomainPolicyResolver;
use Illuminate\Support\Facades\DB;

class CustodyHandoffService
{
    public function __construct(
        private MovementDomainPolicyResolver $policyResolver
    ) {}

    public function handoff(MovementOrder $order, array $data): MovementCustodyLog
    {
        return DB::transaction(function () use ($order, $data) {
            $notes = $data['notes'] ?? '';
            $coldMeta = [];
            if (array_key_exists('delivery_temp_c', $data) && $data['delivery_temp_c'] !== null && $data['delivery_temp_c'] !== '') {
                $coldMeta['delivery_temp_c'] = (float) $data['delivery_temp_c'];
            }
            if (array_key_exists('seal_intact', $data) && $data['seal_intact'] !== null) {
                $coldMeta['seal_intact'] = (bool) $data['seal_intact'];
            }
            if (!empty($coldMeta)) {
                $suffix = ' [Cold Chain e-POD: '
                    . (isset($coldMeta['delivery_temp_c']) ? "Suhu={$coldMeta['delivery_temp_c']}°C" : '')
                    . (isset($coldMeta['seal_intact']) ? ($coldMeta['seal_intact'] ? ', Segel=Utuh' : ', Segel=Rusak') : '')
                    . ']';
                $notes = trim($notes . $suffix);
            }

            $log = MovementCustodyLog::create([
                'company_id' => $order->company_id,
                'movement_order_id' => $order->id,
                'handoff_type' => $data['handoff_type'] ?? 'BAST',
                'from_custodian_id' => $order->current_custodian_id,
                'from_custodian_name' => $order->current_custodian_name ?: $order->sender_name,
                'to_custodian_id' => $data['to_custodian_id'] ?? null,
                'to_custodian_name' => $data['to_custodian_name'],
                'location_label' => $data['location_label'] ?? $order->destination_label,
                'verification_method' => $data['verification_method'] ?? 'DIGITAL_SIGNATURE',
                'otp_code' => $data['otp_code'] ?? null,
                'signature_ref' => $data['signature_ref'] ?? null,
                'photo_ref' => $data['photo_ref'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'notes' => $notes ?: null,
                'handed_over_at' => now(),
            ]);

            $order->update([
                'current_custodian_id' => $data['to_custodian_id'] ?? $order->current_custodian_id,
                'current_custodian_name' => $data['to_custodian_name'],
            ]);

            TrackingEventService::recordForMovement(
                movementOrderId: $order->id,
                eventCode: 'CUSTODY_HANDOFF_' . strtoupper($log->handoff_type),
                title: 'Serah Terima Kustodi: ' . $log->to_custodian_name,
                description: 'Dari ' . ($log->from_custodian_name ?: '-') . ' ke ' . $log->to_custodian_name . ' (' . $log->verification_method . ')',
                epcisEventType: 'ASSOCIATION',
                custodianName: $log->to_custodian_name,
                locationLabel: $log->location_label,
                latitude: $log->latitude,
                longitude: $log->longitude,
                metadata: ['custody_log_id' => $log->id]
            );

            $policy = $this->policyResolver->resolveForOrder($order);
            $policy->afterCustodyHandoff($order, $log, $data);

            return $log;
        });
    }
}
