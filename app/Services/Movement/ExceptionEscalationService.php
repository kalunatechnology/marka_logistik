<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOrder;
use App\Services\Deliveries\TrackingEventService;
use App\Support\AbnormalEventCatalog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ExceptionEscalationService
{
    public function raise(
        MovementOrder $order,
        string $exceptionType,
        string $severity,
        string $title,
        ?string $description = null,
        array $metadata = []
    ): MovementException {
        $exception = MovementException::create([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'exception_type' => $exceptionType,
            'severity' => strtoupper($severity),
            'status' => 'OPEN',
            'title' => $title,
            'description' => $description,
            'reported_by' => Auth::id(),
            'escalated_at' => strtoupper($severity) === 'CRITICAL' ? now() : null,
            'metadata' => !empty($metadata) ? $metadata : null,
        ]);

        TrackingEventService::recordForMovement(
            movementOrderId: $order->id,
            eventCode: 'EXCEPTION_' . strtoupper($exceptionType),
            title: $title,
            description: $description,
            epcisEventType: 'OBJECT',
            custodianName: $order->current_custodian_name,
            locationLabel: $order->destination_label,
            metadata: ['exception_id' => $exception->id, 'severity' => $exception->severity]
        );

        return $exception;
    }

    public function acknowledge(MovementException $exception, ?string $notes = null): MovementException
    {
        $metadata = $exception->metadata ?? [];
        if ($notes) {
            $metadata['acknowledge_notes'] = $notes;
        }

        $exception->update([
            'status' => 'ACKNOWLEDGED',
            'acknowledged_at' => $exception->acknowledged_at ?? now(),
            'acknowledged_by' => $exception->acknowledged_by ?? Auth::id(),
            'metadata' => !empty($metadata) ? $metadata : null,
        ]);

        return $exception->fresh();
    }

    public function recordIntervention(MovementException $exception, string $action, ?string $rootCause = null): MovementException
    {
        $exception->update([
            'status' => 'IN_PROGRESS',
            'acknowledged_at' => $exception->acknowledged_at ?? now(),
            'acknowledged_by' => $exception->acknowledged_by ?? Auth::id(),
            'first_intervention_at' => $exception->first_intervention_at ?? now(),
            'intervention_action' => $action,
            'root_cause' => $rootCause ?? $exception->root_cause,
        ]);

        return $exception->fresh();
    }

    public function resolve(MovementException $exception, ?string $rootCause = null): MovementException
    {
        $effectiveRootCause = trim((string) ($rootCause ?? $exception->root_cause));

        if (mb_strlen($effectiveRootCause) < 5) {
            throw new InvalidArgumentException('Kode atau uraian akar masalah (root_cause) wajib diisi sebelum menutup tiket insiden.');
        }

        $exception->update([
            'status' => 'RESOLVED',
            'root_cause' => $effectiveRootCause,
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        return $exception->fresh();
    }

    public function computeSlaStatus(MovementException $exception): array
    {
        $created = $exception->created_at ? Carbon::parse($exception->created_at) : now();

        // 1. Acknowledge SLA
        if ($exception->acknowledged_at) {
            $ackMinutes = round($created->diffInMinutes(Carbon::parse($exception->acknowledged_at)), 1);
        } else {
            $ackMinutes = round($created->diffInMinutes(now()), 1);
        }

        $ackBreached = $ackMinutes > AbnormalEventCatalog::ACK_SLA_MINUTES;

        // 2. Intervention SLA
        if ($exception->first_intervention_at) {
            $interventionMinutes = round($created->diffInMinutes(Carbon::parse($exception->first_intervention_at)), 1);
        } else {
            $interventionMinutes = round($created->diffInMinutes(now()), 1);
        }

        $interventionBreached = $interventionMinutes > AbnormalEventCatalog::INTERVENTION_SLA_MINUTES;

        return [
            'ack_minutes' => (float) $ackMinutes,
            'ack_breached' => $ackBreached,
            'ack_sla_limit_minutes' => AbnormalEventCatalog::ACK_SLA_MINUTES,
            'intervention_minutes' => (float) $interventionMinutes,
            'intervention_breached' => $interventionBreached,
            'intervention_sla_limit_minutes' => AbnormalEventCatalog::INTERVENTION_SLA_MINUTES,
            'any_breached' => $ackBreached || $interventionBreached,
        ];
    }
}
