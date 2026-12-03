<?php

namespace App\Http\Controllers\Movement;

use App\Http\Controllers\AdminBaseController;
use App\Models\LocationPool;
use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementOutboxEvent;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\Company\CompanyExperienceResolver;
use App\Services\Movement\ColdChainTelemetryService;
use App\Services\Movement\ControlTowerService;
use App\Services\Movement\CustodyHandoffService;
use App\Services\Movement\DispositionService;
use App\Services\Movement\ExceptionEscalationService;
use App\Services\Movement\MovementWorkflowService;
use App\Services\Movement\OcrSettlementService;
use App\Services\Movement\ReconciliationService;
use App\Support\AbnormalEventCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MovementOrderController extends AdminBaseController
{
    public function __construct(
        private MovementWorkflowService $workflowService,
        private CustodyHandoffService $handoffService,
        private ReconciliationService $reconciliationService,
        private DispositionService $dispositionService,
        private ColdChainTelemetryService $telemetryService,
        private ExceptionEscalationService $exceptionService,
        private OcrSettlementService $ocrService,
        private ControlTowerService $controlTowerService
    ) {}

    public function index(Request $request): Response
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $profiles = CompanyExperienceResolver::availableMovementProfilesForCurrentContext();

        $query = MovementOrder::with(['profile', 'items', 'exceptions'])
            ->latest('id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('movement_number', 'like', "%{$s}%")
                    ->orWhere('origin_label', 'like', "%{$s}%")
                    ->orWhere('destination_label', 'like', "%{$s}%")
                    ->orWhere('source_doc_number', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'ALL') {
            $query->where('lifecycle_status', $request->status);
        }

        if ($request->filled('profile_code') && $request->profile_code !== 'ALL') {
            $query->whereHas('profile', fn ($q) => $q->where('code', $request->profile_code));
        }

        return Inertia::render($this->source . 'movements/Index', [
            'title' => $experience['domain_vocabulary']['movement_plural'] ?? 'Universal Movement Orders',
            'orders' => $query->paginate(12)->withQueryString(),
            'profiles' => $profiles,
            'filters' => $request->only(['search', 'status', 'profile_code']),
        ]);
    }

    public function create(): Response
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $profiles = CompanyExperienceResolver::availableMovementProfilesForCurrentContext();

        return Inertia::render($this->source . 'movements/Create', [
            'title' => $experience['domain_vocabulary']['create_cta'] ?? 'Buat Movement Order',
            'profiles' => $profiles,
            'locations' => LocationPool::orderBy('name')->get(['id', 'name', 'type_area', 'latitude', 'longitude']),
            'routeTemplates' => class_exists(\App\Models\RouteTemplate::class) ? \App\Models\RouteTemplate::with('stops')->get() : [],
            'users' => User::forActiveCompany()->orderBy('name')->get(['id', 'name', 'department']),
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin() && !$user->isCompanyAdmin() && $user->hasAnyRole(['finance ocr officer', 'driver']) && !$user->hasAnyRole(['admin planner', 'dedicated fleet dispatcher', 'cold storage operator'])) {
            $msg = 'Akses ditolak: Role Anda tidak memiliki izin untuk membuat order pengiriman atau merencanakan rute.';
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                return response()->json(['meta' => ['success' => false, 'message' => $msg]], 403);
            }
            abort(403, $msg);
        }

        $validated = $request->validate([
            'movement_profile_id' => 'required|exists:movement_profiles,id',
            'source_doc_type' => 'nullable|string|max:48',
            'source_doc_number' => 'nullable|string|max:100',
            'priority' => 'nullable|string|max:24',
            'origin_location_id' => 'nullable|integer',
            'origin_label' => 'required|string|max:191',
            'origin_lat' => 'nullable|numeric',
            'origin_lng' => 'nullable|numeric',
            'origin_zone_bin' => 'nullable|string|max:100',
            'destination_location_id' => 'nullable|integer',
            'destination_label' => 'required|string|max:191',
            'destination_lat' => 'nullable|numeric',
            'destination_lng' => 'nullable|numeric',
            'destination_zone_bin' => 'nullable|string|max:100',
            'planned_distance_km' => 'nullable|numeric',
            'estimated_duration_min' => 'nullable|integer',
            'route_stops' => 'nullable|array',
            'route_geometry' => 'nullable|array',
            'sender_name' => 'nullable|string|max:191',
            'recipient_name' => 'nullable|string|max:191',
            'recipient_contact' => 'nullable|string|max:64',
            'notes' => 'nullable|string',
            'domain_attributes' => 'nullable|array',
            'domain_attributes.min_temp_c' => 'nullable|numeric',
            'domain_attributes.max_temp_c' => 'nullable|numeric',
            'transport' => 'nullable|array',
            'items' => 'required|array|min:1',
            'items.*.item_code' => 'required|string|max:100',
            'items.*.item_name' => 'required|string|max:191',
            'items.*.uom' => 'nullable|string|max:32',
            'items.*.planned_qty' => 'required|numeric|min:0.001',
            'items.*.batch_lot_number' => 'nullable|string|max:100',
            'items.*.expired_at' => 'nullable|date',
            'items.*.fefo_compliant' => 'nullable|boolean',
            'items.*.fefo_override_reason' => 'nullable|string|max:255',
            'items.*.loss_cause_code' => 'nullable|string|in:TEMP_EXCURSION,EXPIRED_SHELF_LIFE,MECHANICAL_DAMAGE,ORDER_ERROR,UNKNOWN',
            'items.*.serial_number' => 'nullable|string|max:120',
            'items.*.asset_tag' => 'nullable|string|max:120',
            'items.*.un_number' => 'nullable|string|max:32',
            'items.*.hazard_class' => 'nullable|string|max:32',
        ]);

        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $allowedProfileCodes = $experience['enabled_movement_profile_codes'] ?? [];
        $profile = MovementProfile::findOrFail($validated['movement_profile_id']);
        if (!empty($allowedProfileCodes) && !in_array($profile->code, $allowedProfileCodes, true)) {
            $msg = "Profil {$profile->code} tidak tersedia untuk klasifikasi aplikasi {$experience['blueprint_code']}.";
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                return response()->json(['meta' => ['success' => false, 'message' => $msg]], 422);
            }
            return back()->withErrors(['movement_profile_id' => $msg])->withInput();
        }

        try {
            $order = $this->workflowService->createOrder($validated);
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                return response()->json(['meta' => ['success' => false, 'message' => $e->getMessage()]], 422);
            }
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('movements.show', ['id' => $order->id])
            ->with('success', "Order {$order->movement_number} berhasil dibuat.");
    }

    public function show($id): Response
    {
        $order = MovementOrder::with([
            'profile',
            'items',
            'transportLinks',
            'custodyLogs',
            'documents',
            'telemetryLogs',
            'exceptions',
            'trackingEvents.actor',
            'outboxEvents',
            'coldChainShipment.legs.compartment.sensor',
            'coldChainShipment.legs.targetChamber',
            'coldChainShipment.capaDispositions.decider',
            'coldChainShipment.capaDispositions.recallCampaign',
            'coldBatchAllocations.batch',
            'ocrSettlement',
        ])->findOrFail($id);

        if (empty($order->route_stops)) {
            $originLat = $order->origin_lat ?? $order->originLocation?->latitude ?? -6.2088;
            $originLng = $order->origin_lng ?? $order->originLocation?->longitude ?? 106.8456;
            $destLat = $order->destination_lat ?? $order->destinationLocation?->latitude ?? -7.2575;
            $destLng = $order->destination_lng ?? $order->destinationLocation?->longitude ?? 112.7521;
            $isDispatched = in_array($order->lifecycle_status, ['DISPATCHED', 'IN_TRANSIT', 'ARRIVED', 'DELIVERED', 'COMPLETED', 'CLOSED'], true);
            $isArrived = in_array($order->lifecycle_status, ['ARRIVED', 'DELIVERED', 'COMPLETED', 'CLOSED'], true);

            $order->route_stops = [
                [
                    'name' => $order->origin_label ?: 'Origin',
                    'latitude' => (float) $originLat,
                    'longitude' => (float) $originLng,
                    'lat' => (float) $originLat,
                    'lng' => (float) $originLng,
                    'pool_type' => 'origin',
                    'status_pool' => $isDispatched,
                    'stop_status' => $isDispatched ? 'completed' : 'pending',
                    'arrived_at' => $order->actual_dispatch_at?->format('H:i') ?? null,
                ],
                [
                    'name' => $order->destination_label ?: 'Destination',
                    'latitude' => (float) $destLat,
                    'longitude' => (float) $destLng,
                    'lat' => (float) $destLat,
                    'lng' => (float) $destLng,
                    'pool_type' => 'destination',
                    'status_pool' => $isArrived,
                    'stop_status' => $isArrived ? 'completed' : ($order->lifecycle_status === 'IN_TRANSIT' ? 'active' : 'pending'),
                    'arrived_at' => $order->actual_arrival_at?->format('H:i') ?? null,
                ],
            ];
        }

        $coldShipment = $order->coldChainShipment;
        $temps = $order->telemetryLogs->pluck('temperature_c')->filter(fn ($v) => $v !== null)->map(fn ($v) => (float) $v);
        $latestLog = $order->telemetryLogs->sortByDesc('id')->first();
        $coldChainSummary = [
            'min_c' => $temps->isNotEmpty() ? round($temps->min(), 2) : ($coldShipment?->min_temp_c !== null ? (float) $coldShipment->min_temp_c : null),
            'max_c' => $temps->isNotEmpty() ? round($temps->max(), 2) : ($coldShipment?->max_temp_c !== null ? (float) $coldShipment->max_temp_c : null),
            'avg_c' => $temps->isNotEmpty() ? round($temps->avg(), 2) : null,
            'mkt_c' => $coldShipment?->mkt_celsius !== null ? (float) $coldShipment->mkt_celsius : $this->telemetryService->calculateMktCelsius($order),
            'pre_cooling_passed' => $coldShipment ? (bool) $coldShipment->pre_cooling_passed : ($latestLog ? (!$latestLog->is_excursion && !$latestLog->door_open) : false),
            'excursion_count' => $coldShipment ? (int) $coldShipment->excursion_count : $order->telemetryLogs->where('is_excursion', true)->count(),
            'compliance_status' => $coldShipment?->compliance_status ?? 'UNASSESSED',
            'thermal_risk_score' => $coldShipment?->thermal_risk_score ?? 0,
            'release_decision' => $coldShipment?->release_decision ?? 'PENDING',
            'cumulative_excursion_min' => (float) ($coldShipment?->cumulative_excursion_min ?? 0),
            'max_excursion_budget_min' => (int) ($coldShipment?->max_excursion_budget_min ?? 30),
            'degree_minutes_exposure' => (float) ($coldShipment?->degree_minutes_exposure ?? 0),
            'capa_status' => $coldShipment?->capa_status,
            'capa_dispositions' => $coldShipment?->capaDispositions ?? [],
            'public_audit_token' => $coldShipment?->public_audit_token,
            'certificate_number' => $coldShipment?->certificate_number,
        ];

        return Inertia::render($this->source . 'movements/Show', [
            'title' => "Detail {$order->movement_number}",
            'order' => $order,
            'coldChainSummary' => $coldChainSummary,
            'users' => User::forActiveCompany()->orderBy('name')->get(['id', 'name', 'department']),
        ]);
    }

    public function controlTower(): Response
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $towerData = $this->controlTowerService->buildForActiveCompany();

        $exceptions = MovementException::with(['order.profile'])
            ->latest('id')
            ->limit(35)
            ->get()
            ->map(function ($ex) {
                $sla = $this->exceptionService->computeSlaStatus($ex);
                $arr = $ex->toArray();
                $arr['sla_status'] = $sla;
                return $arr;
            });

        return Inertia::render($this->source . 'movements/ControlTower', [
            'title' => 'Movement Control Tower & Telemetry',
            'trafficLightSummary' => $towerData['summary'],
            'monitoredOrders' => $towerData['monitored_orders'],
            'abnormalCatalog' => $towerData['abnormal_catalog'],
            'exceptions' => $exceptions,
            'outboxEvents' => MovementOutboxEvent::with('order')->latest('id')->limit(25)->get(),
            'experience' => $experience,
        ]);
    }

    public function reportException(Request $request, $id)
    {
        $order = MovementOrder::findOrFail($id);
        $validated = $request->validate([
            'exception_type' => 'required|string|max:64',
            'severity' => 'nullable|string|in:LOW,MEDIUM,HIGH,CRITICAL',
            'title' => 'required|string|max:191',
            'description' => 'nullable|string|max:1000',
        ]);

        $catalogItem = AbnormalEventCatalog::get($validated['exception_type']);
        $severity = $validated['severity'] ?? ($catalogItem['severity'] ?? 'MEDIUM');

        $exception = $this->exceptionService->raise(
            $order,
            $validated['exception_type'],
            $severity,
            $validated['title'],
            $validated['description'] ?? ($catalogItem['description'] ?? null)
        );

        return response()->json([
            'data' => $exception,
            'meta' => ['success' => true, 'message' => 'Insiden abnormalitas berhasil dilaporkan'],
        ]);
    }

    public function transition(Request $request, $id)
    {
        $order = MovementOrder::with('profile')->findOrFail($id);
        $validated = $request->validate([
            'target_status' => 'required|string|max:40',
            'notes' => 'nullable|string',
        ]);

        try {
            $updated = $this->workflowService->transitionLifecycle($order, $validated['target_status'], $validated);
            return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'Status berhasil diperbarui ke ' . $updated->lifecycle_status]]);
        } catch (\Throwable $e) {
            return response()->json(['meta' => ['success' => false, 'message' => $e->getMessage()]], 422);
        }
    }

    public function handoff(Request $request, $id)
    {
        $order = MovementOrder::with('profile')->findOrFail($id);
        $validated = $request->validate([
            'handoff_type' => 'nullable|string|max:48',
            'to_custodian_id' => 'nullable|integer',
            'to_custodian_name' => 'required|string|max:191',
            'location_label' => 'nullable|string|max:191',
            'verification_method' => 'nullable|string|max:48',
            'otp_code' => 'nullable|string|max:16',
            'delivery_temp_c' => 'nullable|numeric',
            'seal_intact' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        $log = $this->handoffService->handoff($order, $validated);
        return response()->json(['data' => $log, 'meta' => ['success' => true, 'message' => 'Serah terima kustodi berhasil dicatat']]);
    }

    public function reconcile(Request $request, $id)
    {
        $order = MovementOrder::with(['profile', 'items'])->findOrFail($id);
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.dispatched_qty' => 'required|numeric|min:0',
            'items.*.received_good_qty' => 'required|numeric|min:0',
            'items.*.received_damaged_qty' => 'required|numeric|min:0',
            'items.*.shortage_qty' => 'required|numeric|min:0',
            'items.*.remaining_transit_qty' => 'nullable|numeric|min:0',
            'items.*.loss_cause_code' => 'nullable|string|in:TEMP_EXCURSION,EXPIRED_SHELF_LIFE,MECHANICAL_DAMAGE,ORDER_ERROR,UNKNOWN',
        ]);

        try {
            $updated = $this->reconciliationService->reconcile($order, $validated['items']);
            return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'Rekonsiliasi 3-event selesai']]);
        } catch (\Throwable $e) {
            return response()->json(['meta' => ['success' => false, 'message' => $e->getMessage()]], 422);
        }
    }

    public function quarantineGrade(Request $request, $id)
    {
        $order = MovementOrder::with('profile')->findOrFail($id);
        $validated = $request->validate([
            'grade' => 'required|string|max:40',
            'notes' => 'nullable|string',
        ]);

        $updated = $this->dispositionService->quarantineAndGrade($order, $validated['grade'], $validated['notes'] ?? null);
        return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'Karantina & grading kondisi dicatat']]);
    }

    public function dispose(Request $request, $id)
    {
        $order = MovementOrder::with('profile')->findOrFail($id);
        $validated = $request->validate([
            'disposition' => 'required|string|max:40',
            'notes' => 'nullable|string',
        ]);

        try {
            $updated = $this->dispositionService->dispose($order, $validated['disposition'], $validated['notes'] ?? null);
            return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'Disposisi akhir berhasil ditetapkan']]);
        } catch (\Throwable $e) {
            return response()->json(['meta' => ['success' => false, 'message' => $e->getMessage()]], 422);
        }
    }

    public function recordTelemetry(Request $request, $id)
    {
        $order = MovementOrder::with(['profile', 'coldChainShipment'])->findOrFail($id);
        if ($order->domain_category !== 'COLD_CHAIN_FOOD' && !$order->profile?->requires_temperature_monitoring) {
            return response()->json([
                'meta' => ['success' => false, 'message' => 'Telemetry suhu hanya berlaku untuk order dengan profil Cold Chain.'],
            ], 422);
        }

        $validated = $request->validate([
            'sensor_id' => 'nullable|string|max:64',
            'reading_stage' => 'nullable|string|in:PRE_COOLING,LOADING,IN_TRANSIT,UNLOADING,EPOD_HANDOFF',
            'temperature_c' => 'required|numeric',
            'humidity_pct' => 'nullable|numeric',
            'door_open' => 'nullable|boolean',
        ]);

        $log = $this->telemetryService->record($order, $validated);
        return response()->json(['data' => $log, 'meta' => ['success' => true, 'message' => $log->is_excursion ? 'PERINGATAN: Temperature Excursion Terdeteksi!' : 'Telemetry suhu normal tercatat']]);
    }

    public function acknowledgeException(Request $request, $exceptionId)
    {
        $exception = MovementException::findOrFail($exceptionId);
        $updated = $this->exceptionService->acknowledge($exception, $request->input('notes'));
        return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'Exception di-acknowledge']]);
    }

    public function interveneException(Request $request, $exceptionId)
    {
        $exception = MovementException::findOrFail($exceptionId);
        $validated = $request->validate([
            'action' => 'required|string|max:1000',
            'root_cause' => 'nullable|string|max:500',
        ]);

        $updated = $this->exceptionService->recordIntervention($exception, $validated['action'], $validated['root_cause'] ?? null);
        return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'Intervensi CAPA berhasil dicatat']]);
    }

    public function submitOcr(Request $request, $id)
    {
        $order = MovementOrder::findOrFail($id);
        $validated = $request->validate([
            'spm_number' => 'nullable|string|max:64',
            'voucher_allowance_idr' => 'nullable|numeric|min:0',
            'actual_fuel_idr' => 'nullable|numeric|min:0',
            'actual_toll_idr' => 'nullable|numeric|min:0',
            'actual_other_idr' => 'nullable|numeric|min:0',
            'demurrage_detention_idr' => 'nullable|numeric|min:0',
        ]);

        $ocr = $this->ocrService->submitActualCosts($order, $validated);
        return response()->json(['data' => $ocr, 'meta' => ['success' => true, 'message' => 'Biaya aktual OCR berhasil diajukan']]);
    }

    public function verifyOcrCashier(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isCompanyAdmin() && !$user->hasRole('finance ocr officer') && !$user->can('verify_ocr_cashier'))) {
            $msg = 'Akses ditolak: Hanya Finance & OCR Settlement Officer atau Company Admin yang berhak melakukan Verifikasi Kasir OCR.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['meta' => ['success' => false, 'message' => $msg]], 403);
            }
            abort(403, $msg);
        }

        $order = MovementOrder::with('ocrSettlement')->findOrFail($id);
        $ocr = $order->ocrSettlement ?? abort(404, 'Data OCR Settlement tidak ditemukan');

        try {
            $updated = $this->ocrService->verifyByCashier($ocr);
            return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'OCR Settlement diverifikasi oleh Kasir']]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['meta' => ['success' => false, 'message' => $e->getMessage()]], 422);
        }
    }

    public function approveOcrAr(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isCompanyAdmin() && !$user->hasRole('finance ocr officer') && !$user->can('approve_ocr_ar'))) {
            $msg = 'Akses ditolak: Hanya Finance & OCR Settlement Officer atau Company Admin yang berhak melakukan Approval AR OCR.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['meta' => ['success' => false, 'message' => $msg]], 403);
            }
            abort(403, $msg);
        }

        $order = MovementOrder::with('ocrSettlement')->findOrFail($id);
        $ocr = $order->ocrSettlement ?? abort(404, 'Data OCR Settlement tidak ditemukan');

        $validated = $request->validate([
            'invoice_number' => 'required|string|max:64',
        ]);

        try {
            $updated = $this->ocrService->approveByArAndInvoice($ocr, $validated['invoice_number']);
            return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'OCR Settlement disetujui AR & diterbitkan Invoice']]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['meta' => ['success' => false, 'message' => $e->getMessage()]], 422);
        }
    }

    public function resolveException(Request $request, $exceptionId)
    {
        $exception = MovementException::findOrFail($exceptionId);
        try {
            $updated = $this->exceptionService->resolve($exception, $request->input('root_cause'));
            return response()->json(['data' => $updated, 'meta' => ['success' => true, 'message' => 'Exception berhasil diselesaikan']]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['meta' => ['success' => false, 'message' => $e->getMessage()]], 422);
        }
    }
}
