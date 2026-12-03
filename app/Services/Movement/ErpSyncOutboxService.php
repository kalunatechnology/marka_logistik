<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementOutboxEvent;
use Illuminate\Support\Str;

class ErpSyncOutboxService
{
    public function emit(
        MovementOrder $order,
        string $eventType,
        string $targetErpModule = 'Inventory V2',
        array $extraPayload = []
    ): MovementOutboxEvent {
        $idempotencyKey = sprintf(
            '%s:%s:%s',
            $eventType,
            $order->movement_number,
            Str::uuid()->toString()
        );

        $payload = array_merge([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'movement_number' => $order->movement_number,
            'profile_code' => $order->profile?->code,
            'source_doc_type' => $order->source_doc_type,
            'source_doc_number' => $order->source_doc_number,
            'lifecycle_status' => $order->lifecycle_status,
            'resolution_status' => $order->resolution_status,
            'custodian_name' => $order->current_custodian_name,
            'occurred_at' => now()->toIso8601String(),
        ], $extraPayload);

        return MovementOutboxEvent::create([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'event_type' => $eventType,
            'target_erp_module' => $targetErpModule,
            'idempotency_key' => $idempotencyKey,
            'payload' => $payload,
            'status' => 'PENDING',
            'attempts' => 0,
        ]);
    }

    public function emitGeneric(
        int $companyId,
        string $eventType,
        string $targetErpModule = 'Inventory V2',
        array $payload = [],
        ?int $movementOrderId = null
    ): MovementOutboxEvent {
        $idempotencyKey = sprintf(
            '%s:%s:%s',
            $eventType,
            $movementOrderId ? "ORD-{$movementOrderId}" : "CO-{$companyId}",
            Str::uuid()->toString()
        );

        return MovementOutboxEvent::create([
            'company_id' => $companyId,
            'movement_order_id' => $movementOrderId,
            'event_type' => $eventType,
            'target_erp_module' => $targetErpModule,
            'idempotency_key' => $idempotencyKey,
            'payload' => array_merge([
                'company_id' => $companyId,
                'movement_order_id' => $movementOrderId,
                'occurred_at' => now()->toIso8601String(),
            ], $payload),
            'status' => 'PENDING',
            'attempts' => 0,
        ]);
    }
}
