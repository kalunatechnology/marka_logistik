<?php

namespace App\Services\Movement;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Movement\MovementDocument;
use App\Models\Movement\MovementItem;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\Movement\MovementTransportLink;
use App\Services\Deliveries\TrackingEventService;
use App\Services\Movement\Policies\MovementDomainPolicyResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MovementWorkflowService
{
    public function __construct(
        private ErpSyncOutboxService $outboxService,
        private MovementDomainPolicyResolver $policyResolver
    ) {}

    public function createOrder(array $data): MovementOrder
    {
        return DB::transaction(function () use ($data) {
            $profile = MovementProfile::findOrFail($data['movement_profile_id']);
            $companyId = $data['company_id'] ?? BelongsToCompany::resolveActiveCompanyId() ?? 1;

            $policy = $this->policyResolver->resolve($profile, $companyId);
            $policy->validateOrderCreation($profile, $data);

            $prefix = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', $profile->code), 0, 4));
            $movementNumber = $data['movement_number'] ?? ($prefix . '-' . now()->format('Ymd') . '-' . str_pad((string) rand(100, 999), 3, '0', STR_PAD_LEFT));

            $order = MovementOrder::create([
                'company_id' => $companyId,
                'movement_number' => $movementNumber,
                'movement_profile_id' => $profile->id,
                'domain_category' => $policy->domainCategory(),
                'source_doc_type' => $data['source_doc_type'] ?? null,
                'source_doc_number' => $data['source_doc_number'] ?? null,
                'priority' => $data['priority'] ?? 'NORMAL',
                'origin_location_id' => $data['origin_location_id'] ?? null,
                'origin_label' => $data['origin_label'],
                'origin_lat' => $data['origin_lat'] ?? null,
                'origin_lng' => $data['origin_lng'] ?? null,
                'origin_zone_bin' => $data['origin_zone_bin'] ?? null,
                'destination_location_id' => $data['destination_location_id'] ?? null,
                'destination_label' => $data['destination_label'],
                'destination_lat' => $data['destination_lat'] ?? null,
                'destination_lng' => $data['destination_lng'] ?? null,
                'destination_zone_bin' => $data['destination_zone_bin'] ?? null,
                'route_stops' => $data['route_stops'] ?? null,
                'route_geometry' => $data['route_geometry'] ?? null,
                'requester_id' => $data['requester_id'] ?? Auth::id(),
                'sender_name' => $data['sender_name'] ?? (Auth::user()?->name ?? 'System'),
                'current_custodian_id' => $data['current_custodian_id'] ?? Auth::id(),
                'current_custodian_name' => $data['current_custodian_name'] ?? ($data['sender_name'] ?? Auth::user()?->name ?? 'Pengirim'),
                'recipient_name' => $data['recipient_name'] ?? null,
                'recipient_contact' => $data['recipient_contact'] ?? null,
                'planned_dispatch_at' => $data['planned_dispatch_at'] ?? now(),
                'planned_arrival_at' => $data['planned_arrival_at'] ?? now()->addDay(),
                'planned_distance_km' => $data['planned_distance_km'] ?? null,
                'estimated_duration_min' => $data['estimated_duration_min'] ?? null,
                'budget_cost_idr' => $data['budget_cost_idr'] ?? null,
                'container_number' => $data['container_number'] ?? null,
                'eir_number' => $data['eir_number'] ?? null,
                'free_time_expires_at' => $data['free_time_expires_at'] ?? null,
                'lifecycle_status' => 'DRAFT',
                'transport_status' => $profile->requires_transport ? 'PLANNED' : 'NOT_REQUIRED',
                'condition_status' => 'NORMAL',
                'resolution_status' => 'OPEN',
                'domain_attributes' => $data['domain_attributes'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] ?? [] as $itemRow) {
                MovementItem::create([
                    'company_id' => $companyId,
                    'movement_order_id' => $order->id,
                    'item_type' => $itemRow['item_type'] ?? 'SKU',
                    'item_code' => $itemRow['item_code'],
                    'item_name' => $itemRow['item_name'],
                    'uom' => $itemRow['uom'] ?? 'PCS',
                    'planned_qty' => (float) ($itemRow['planned_qty'] ?? 1),
                    'dispatched_qty' => (float) ($itemRow['dispatched_qty'] ?? $itemRow['planned_qty'] ?? 1),
                    'batch_lot_number' => $itemRow['batch_lot_number'] ?? $itemRow['batch_number'] ?? null,
                    'expired_at' => $itemRow['expired_at'] ?? null,
                    'fefo_compliant' => array_key_exists('fefo_compliant', $itemRow) ? (bool) $itemRow['fefo_compliant'] : true,
                    'fefo_override_reason' => $itemRow['fefo_override_reason'] ?? null,
                    'loss_cause_code' => $itemRow['loss_cause_code'] ?? null,
                    'serial_number' => $itemRow['serial_number'] ?? null,
                    'asset_tag' => $itemRow['asset_tag'] ?? null,
                    'un_number' => $itemRow['un_number'] ?? null,
                    'hazard_class' => $itemRow['hazard_class'] ?? null,
                    'unit_cost' => $itemRow['unit_cost'] ?? null,
                ]);
            }

            if ($profile->requires_transport && !empty($data['transport'])) {
                MovementTransportLink::create([
                    'company_id' => $companyId,
                    'movement_order_id' => $order->id,
                    'delivery_id' => $data['transport']['delivery_id'] ?? null,
                    'leg_sequence' => 1,
                    'transport_mode' => $data['transport']['transport_mode'] ?? 'ROAD_OWN_FLEET',
                    'carrier_name' => $data['transport']['carrier_name'] ?? null,
                    'vehicle_plate' => $data['transport']['vehicle_plate'] ?? null,
                    'driver_name' => $data['transport']['driver_name'] ?? null,
                    'seal_number' => $data['transport']['seal_number'] ?? null,
                    'reefer_unit_id' => $data['transport']['reefer_unit_id'] ?? null,
                    'status' => 'PLANNED',
                ]);
            }

            $policy->afterOrderCreated($order, $data);

            TrackingEventService::recordForMovement(
                movementOrderId: $order->id,
                eventCode: 'MOVEMENT_CREATED',
                title: "Order {$order->movement_number} Dibuat ({$profile->name})",
                description: "Dari {$order->origin_label} menuju {$order->destination_label}",
                epcisEventType: 'OBJECT',
                custodianName: $order->current_custodian_name,
                locationLabel: $order->origin_label
            );

            return $order->load(['profile', 'items', 'transportLinks', 'coldChainShipment', 'ocrSettlement']);
        });
    }

    public function transitionLifecycle(MovementOrder $order, string $targetStatus, array $context = []): MovementOrder
    {
        $profile = $order->profile;
        $targetStatus = strtoupper($targetStatus);
        $stageGates = $profile?->stage_gates ?? ['DRAFT', 'DISPATCHED', 'ARRIVED', 'COMPLETED'];

        if (!in_array($targetStatus, $stageGates, true)) {
            throw new InvalidArgumentException("Status '{$targetStatus}' tidak termasuk dalam stage gates profil {$profile?->code}.");
        }

        $policy = $this->policyResolver->resolveForOrder($order);
        $policy->validateBeforeTransition($order, $targetStatus, $context);

        return DB::transaction(function () use ($order, $targetStatus, $context) {
            $updates = ['lifecycle_status' => $targetStatus];

            if ($targetStatus === 'APPROVED') {
                $updates['approver_id'] = Auth::id();
            }
            if ($targetStatus === 'DISPATCHED') {
                $updates['actual_dispatch_at'] = $context['actual_dispatch_at'] ?? now();
                $updates['origin_gate_in_at'] = $context['origin_gate_in_at'] ?? ($order->origin_gate_in_at ?? now());
                if ($order->profile?->requires_transport) {
                    $updates['transport_status'] = 'IN_TRANSIT';
                }
            }
            if ($targetStatus === 'ARRIVED') {
                $updates['actual_arrival_at'] = $context['actual_arrival_at'] ?? now();
                $updates['dest_gate_in_at'] = $context['dest_gate_in_at'] ?? ($order->dest_gate_in_at ?? now());
                if ($order->profile?->requires_transport) {
                    $updates['transport_status'] = 'ARRIVED';
                }
            }
            if ($targetStatus === 'COMPLETED') {
                $updates['completed_at'] = now();
                if (!empty($context['pod_verified_at'])) {
                    $updates['pod_verified_at'] = $context['pod_verified_at'];
                }
                if ($order->resolution_status === 'OPEN') {
                    $updates['resolution_status'] = 'RESOLVED';
                }
            }

            $order->update($updates);

            TrackingEventService::recordForMovement(
                movementOrderId: $order->id,
                eventCode: 'LIFECYCLE_' . $targetStatus,
                title: "Status Perpindahan: {$targetStatus}",
                description: $context['notes'] ?? null,
                epcisEventType: 'OBJECT',
                custodianName: $order->current_custodian_name,
                locationLabel: $targetStatus === 'DISPATCHED' ? $order->origin_label : $order->destination_label
            );

            if ($targetStatus === 'DISPATCHED') {
                $this->outboxService->emit($order->fresh('profile'), 'movement.dispatched', 'Inventory V2');
            }

            return $order->fresh(['profile', 'items', 'custodyLogs', 'outboxEvents', 'coldChainShipment', 'ocrSettlement']);
        });
    }

    public function attachDocument(MovementOrder $order, array $data): MovementDocument
    {
        return MovementDocument::create([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'document_type' => strtoupper($data['document_type']),
            'document_number' => $data['document_number'] ?? null,
            'file_path' => $data['file_path'] ?? null,
            'status' => $data['status'] ?? 'VERIFIED',
            'uploaded_by' => Auth::id(),
            'verified_at' => now(),
            'metadata' => $data['metadata'] ?? null,
        ]);
    }
}
