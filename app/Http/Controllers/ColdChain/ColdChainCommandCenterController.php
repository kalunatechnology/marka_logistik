<?php

namespace App\Http\Controllers\ColdChain;

use App\Http\Controllers\Controller;
use App\Models\ColdChain\ColdChamber;
use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOrder;
use App\Services\ColdChain\ColdChainAuditPortalService;
use App\Services\Movement\ExceptionEscalationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ColdChainCommandCenterController extends Controller
{
    public function __construct(
        protected ColdChainAuditPortalService $portalService,
        protected ExceptionEscalationService $exceptionService
    ) {}

    public function index(): Response
    {
        $feedData = $this->buildFeedData();

        return Inertia::render('admin/cold_chain/CommandCenter', [
            'initialFeed' => $feedData,
        ]);
    }

    public function liveFeed(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->buildFeedData(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function publishAuditLink(Request $request, int $orderId): JsonResponse
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isCompanyAdmin() && !$user->hasRole('cold chain qa officer') && !$user->can('publish_cold_audit'))) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya QA / QC & CAPA Officer atau Company Admin yang berhak menerbitkan Portal Audit Publik.',
            ], 403);
        }

        $order = MovementOrder::with('coldChainShipment')->findOrFail($orderId);
        $shipment = $order->coldChainShipment;

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment Cold Chain tidak ditemukan untuk order ini.',
            ], 404);
        }

        $validDays = (int) $request->input('valid_days', 30);
        $shipment = $this->portalService->publishAuditPortal($shipment, $validDays);

        $portalUrl = url("/cold-audit/{$shipment->public_audit_token}");

        return response()->json([
            'success' => true,
            'message' => 'Tautan audit publik berhasil diterbitkan.',
            'data' => [
                'token' => $shipment->public_audit_token,
                'portal_url' => $portalUrl,
                'certificate_number' => $shipment->certificate_number,
                'expires_at' => $shipment->public_audit_expires_at?->format('d M Y H:i'),
                'audit_hash_sha256' => $shipment->audit_hash_sha256,
            ],
        ]);
    }

    protected function buildFeedData(): array
    {
        $chambers = ColdChamber::with('location')->get();

        $activeOrders = MovementOrder::whereHas('coldChainShipment')
            ->whereIn('lifecycle_status', ['DISPATCHED', 'IN_TRANSIT', 'DEPARTED', 'ARRIVED', 'DRAFT', 'CONFIRMED'])
            ->with([
                'coldChainShipment.legs',
                'exceptions',
                'originLocation',
                'destinationLocation',
                'items',
            ])
            ->latest('updated_at')
            ->take(25)
            ->get();

        $openExceptions = MovementException::whereIn('status', ['OPEN', 'ACKNOWLEDGED', 'IN_PROGRESS'])
            ->whereIn('exception_type', ['TEMP_EXCURSION', 'DOOR_OPEN_ALERT', 'DOCK_THERMAL_SHOCK', 'THERMAL_BUDGET_BREACHED', 'PRODUCT_RECALL'])
            ->with(['order.coldChainShipment'])
            ->latest()
            ->take(15)
            ->get();

        $slaQueue = $openExceptions->map(function ($exc) {
            $sla = $this->exceptionService->computeSlaStatus($exc);
            return [
                'id' => $exc->id,
                'order_id' => $exc->movement_order_id,
                'movement_number' => $exc->order?->movement_number,
                'exception_type' => $exc->exception_type,
                'severity' => $exc->severity,
                'status' => $exc->status,
                'title' => $exc->title,
                'description' => $exc->description,
                'elapsed_minutes' => $sla['elapsed_minutes'],
                'ack_sla_status' => $sla['ack_sla_status'],
                'intervention_sla_status' => $sla['intervention_sla_status'],
                'temp_regime' => $exc->order?->coldChainShipment?->temp_regime,
                'release_decision' => $exc->order?->coldChainShipment?->release_decision,
                'created_at' => $exc->created_at->format('H:i'),
            ];
        })->values()->all();

        $normalChambersCount = $chambers->where('status', 'NORMAL')->count();
        $warningChambersCount = $chambers->whereIn('status', ['WARNING', 'EXCURSION'])->count();

        $capaHoldCount = ColdChainShipment::whereIn('release_decision', ['HOLD_FOR_QC', 'AUTO_QUARANTINED'])
            ->where('capa_status', '!=', 'CLOSED')
            ->count();

        return [
            'stats' => [
                'total_chambers' => $chambers->count(),
                'normal_chambers' => $normalChambersCount,
                'excursion_chambers' => $warningChambersCount,
                'active_orders_count' => $activeOrders->count(),
                'open_sla_incidents' => count($slaQueue),
                'open_capa_count' => $capaHoldCount,
            ],
            'chambers' => $chambers->map(function ($c) {
                return [
                    'id' => $c->id,
                    'code' => $c->code,
                    'name' => $c->name,
                    'location_name' => $c->location?->name ?? 'Gudang Utama',
                    'temp_regime' => $c->temp_regime,
                    'target_min_c' => (float) $c->target_min_c,
                    'target_max_c' => (float) $c->target_max_c,
                    'current_temp_c' => $c->current_temp_c !== null ? (float) $c->current_temp_c : null,
                    'current_humidity_pct' => $c->current_humidity_pct !== null ? (float) $c->current_humidity_pct : null,
                    'occupied_pallets' => (int) $c->occupied_pallets,
                    'capacity_pallets' => (int) $c->capacity_pallets,
                    'occupancy_pct' => $c->capacity_pallets > 0 ? round(($c->occupied_pallets / $c->capacity_pallets) * 100, 1) : 0,
                    'status' => $c->status,
                    'last_monitored_at' => $c->last_monitored_at?->format('H:i') ?? '-',
                ];
            })->values()->all(),
            'active_orders' => $activeOrders->map(function ($ord) {
                $shipment = $ord->coldChainShipment;
                return [
                    'id' => $ord->id,
                    'movement_number' => $ord->movement_number,
                    'lifecycle_status' => $ord->lifecycle_status,
                    'origin_label' => $ord->origin_label,
                    'destination_label' => $ord->destination_label,
                    'recipient_name' => $ord->recipient_name,
                    'temp_regime' => $shipment?->temp_regime,
                    'min_temp_c' => $shipment?->min_temp_c !== null ? (float) $shipment->min_temp_c : null,
                    'max_temp_c' => $shipment?->max_temp_c !== null ? (float) $shipment->max_temp_c : null,
                    'mkt_celsius' => $shipment?->mkt_celsius !== null ? (float) $shipment->mkt_celsius : null,
                    'thermal_risk_score' => (int) ($shipment?->thermal_risk_score ?? 0),
                    'release_decision' => $shipment?->release_decision ?? 'SAFE_TO_RELEASE',
                    'compliance_status' => $shipment?->compliance_status ?? 'COMPLIANT',
                    'public_audit_token' => $shipment?->public_audit_token,
                    'certificate_number' => $shipment?->certificate_number,
                    'exceptions_count' => $ord->exceptions->count(),
                    'legs_count' => count($shipment?->legs ?? []),
                ];
            })->values()->all(),
            'sla_queue' => $slaQueue,
        ];
    }
}
