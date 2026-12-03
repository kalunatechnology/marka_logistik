<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\ApiBaseController;
use App\Models\Movement\MovementOrder;
use App\Services\Company\CompanyExperienceResolver;
use App\Services\Deliveries\TrackingEventService;
use App\Services\Movement\CustodyHandoffService;
use App\Services\Movement\OcrSettlementService;
use App\Services\Movement\MovementWorkflowService;
use Illuminate\Http\Request;

class MovementApiController extends ApiBaseController
{
    public function __construct(
        private MovementWorkflowService $workflowService,
        private CustodyHandoffService $handoffService,
        private OcrSettlementService $ocrService
    ) {}

    private function blueprintToDomainCategory(string $blueprintCode): string
    {
        return match ($blueprintCode) {
            'APP_COLD_CHAIN_FOOD' => 'COLD_CHAIN_FOOD',
            'APP_WAREHOUSE_DIST' => 'WAREHOUSE_DIST',
            'APP_CORPORATE_ASSET' => 'CORPORATE_ASSET',
            default => 'THREE_PL_UNIVERSAL',
        };
    }

    public function context()
    {
        $user = auth('api')->user() ?? auth()->user();
        $company = $user?->company;
        $experience = CompanyExperienceResolver::resolveForCurrentContext();

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user?->id,
                    'name' => $user?->name,
                    'email' => $user?->email,
                    'user_scope' => $user?->user_scope ?? 'in_company',
                ],
                'company_id' => $company?->id,
                'company_name' => $company?->name,
                'app_blueprint_code' => $experience['blueprint_code'] ?? 'APP_3PL_UNIVERSAL',
                'has_bsp_integration' => (bool) ($company?->has_bsp_integration ?? false),
                'domain_vocabulary' => $experience['domain_vocabulary'] ?? [],
                'enabled_movement_profile_codes' => $experience['enabled_movement_profile_codes'] ?? [],
            ],
            'meta' => ['success' => true, 'message' => 'Context aplikasi berhasil dimuat'],
        ]);
    }

    public function index(Request $request)
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $blueprintCode = $experience['blueprint_code'] ?? 'APP_3PL_UNIVERSAL';
        $domainCategory = $this->blueprintToDomainCategory($blueprintCode);

        $relations = ['profile', 'items'];
        if ($blueprintCode === 'APP_COLD_CHAIN_FOOD') {
            $relations[] = 'coldChainShipment';
        } else {
            $relations[] = 'ocrSettlement';
        }

        $orders = MovementOrder::with($relations)
            ->where(function ($q) use ($domainCategory) {
                $q->where('domain_category', $domainCategory)
                    ->orWhereNull('domain_category');
            })
            ->latest('id')
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => $orders,
            'meta' => ['success' => true, 'blueprint_code' => $blueprintCode],
        ]);
    }

    public function show($id)
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $blueprintCode = $experience['blueprint_code'] ?? 'APP_3PL_UNIVERSAL';
        $domainCategory = $this->blueprintToDomainCategory($blueprintCode);

        $relations = ['profile', 'items', 'custodyLogs', 'trackingEvents', 'exceptions'];
        if ($blueprintCode === 'APP_COLD_CHAIN_FOOD') {
            $relations[] = 'coldChainShipment';
            $relations[] = 'telemetryLogs';
        } else {
            $relations[] = 'ocrSettlement';
        }

        $order = MovementOrder::with($relations)
            ->where(function ($q) use ($domainCategory) {
                $q->where('domain_category', $domainCategory)
                    ->orWhereNull('domain_category');
            })
            ->findOrFail($id);

        return response()->json([
            'data' => $order,
            'meta' => ['success' => true, 'blueprint_code' => $blueprintCode],
        ]);
    }

    public function checkpoint(Request $request, $id)
    {
        $order = MovementOrder::with(['profile', 'coldChainShipment'])->findOrFail($id);

        $validated = $request->validate([
            'checkpoint_type' => 'required|string|in:ORIGIN_GATE_IN,LOADING_START,LOADING_END,DISPATCHED,DEST_GATE_IN,UNLOADING_START,UNLOADING_END,ARRIVED,PUTAWAY_COMPLETED',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'notes' => 'nullable|string|max:500',
        ]);

        $type = $validated['checkpoint_type'];
        $columnMap = [
            'ORIGIN_GATE_IN' => 'origin_gate_in_at',
            'LOADING_START' => 'loading_start_at',
            'LOADING_END' => 'loading_end_at',
            'DEST_GATE_IN' => 'dest_gate_in_at',
            'UNLOADING_START' => 'unloading_start_at',
            'UNLOADING_END' => 'unloading_end_at',
            'PUTAWAY_COMPLETED' => 'putaway_completed_at',
        ];

        try {
            if (in_array($type, ['DISPATCHED', 'ARRIVED'], true)) {
                $order = $this->workflowService->transitionLifecycle($order, $type, [
                    'notes' => $validated['notes'] ?? "Checkpoint {$type}",
                ]);
            } elseif (isset($columnMap[$type])) {
                $col = $columnMap[$type];
                $order->update([$col => now()]);
            }

            TrackingEventService::recordForMovement(
                movementOrderId: $order->id,
                eventCode: 'CHECKPOINT_' . $type,
                title: "Checkpoint Driver: {$type}",
                description: $validated['notes'] ?? null,
                epcisEventType: 'OBJECT',
                custodianName: $order->current_custodian_name,
                locationLabel: $order->destination_label,
                latitude: $validated['latitude'] ?? null,
                longitude: $validated['longitude'] ?? null
            );

            return response()->json([
                'data' => $order->fresh(['profile', 'coldChainShipment', 'ocrSettlement']),
                'meta' => ['success' => true, 'message' => "Checkpoint {$type} berhasil dicatat"],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'meta' => ['success' => false, 'message' => $e->getMessage()],
            ], 422);
        }
    }

    public function epod(Request $request, $id)
    {
        $order = MovementOrder::with(['profile', 'coldChainShipment'])->findOrFail($id);
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $isColdChain = ($experience['blueprint_code'] ?? '') === 'APP_COLD_CHAIN_FOOD'
            || $order->domain_category === 'COLD_CHAIN_FOOD';

        $validated = $request->validate([
            'to_custodian_name' => 'required|string|max:191',
            'verification_method' => 'nullable|string|max:48',
            'otp_code' => 'nullable|string|max:16',
            'photo_ref' => 'nullable|string|max:255',
            'signature_ref' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'delivery_temp_c' => $isColdChain ? 'required|numeric' : 'nullable|numeric',
            'seal_intact' => $isColdChain ? 'required|boolean' : 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        try {
            $validated['handoff_type'] = 'EPOD';
            $log = $this->handoffService->handoff($order, $validated);

            return response()->json([
                'data' => $log,
                'meta' => ['success' => true, 'message' => 'e-POD berhasil dicatat'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'meta' => ['success' => false, 'message' => $e->getMessage()],
            ], 422);
        }
    }

    public function ocrExpenses(Request $request, $id)
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        if (($experience['blueprint_code'] ?? '') === 'APP_COLD_CHAIN_FOOD') {
            return response()->json([
                'meta' => ['success' => false, 'message' => 'Endpoint OCR Expenses hanya untuk kategori 3PL & Warehouse.'],
            ], 403);
        }

        $order = MovementOrder::findOrFail($id);
        $validated = $request->validate([
            'actual_fuel_idr' => 'nullable|numeric|min:0',
            'actual_toll_idr' => 'nullable|numeric|min:0',
            'actual_other_idr' => 'nullable|numeric|min:0',
            'demurrage_detention_idr' => 'nullable|numeric|min:0',
        ]);

        $ocr = $this->ocrService->submitActualCosts($order, $validated);

        return response()->json([
            'data' => $ocr,
            'meta' => ['success' => true, 'message' => 'Biaya OCR perjalanan berhasil disubmit'],
        ]);
    }
}
