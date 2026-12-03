<?php

namespace App\Http\Controllers\ColdChain;

use App\Http\Controllers\AdminBaseController;
use App\Models\ColdChain\ColdChamber;
use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\ColdChain\ColdIoTSensor;
use App\Models\ColdChain\ReeferCompartment;
use App\Models\ColdChain\ColdShipmentLeg;
use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementOrder;
use App\Models\Trailer;
use App\Services\ColdChain\ColdChamberMonitoringService;
use App\Services\ColdChain\FefoAllocationEngine;
use App\Services\ColdChain\MultiLegColdHandoffService;
use App\Services\Company\CompanyExperienceResolver;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ColdChainController extends AdminBaseController
{
    public function __construct(
        private ColdChamberMonitoringService $chamberService,
        private FefoAllocationEngine $fefoEngine,
        private MultiLegColdHandoffService $multiLegService
    ) {}

    public function chambers(Request $request): Response
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();

        $chambers = ColdChamber::with(['locationPool'])
            ->withCount(['inventoryBatches'])
            ->orderBy('code')
            ->get();

        return Inertia::render($this->source . 'cold_chain/Chambers', [
            'title' => 'Cold Storage Chambers & Ante-Rooms',
            'chambers' => $chambers,
            'experience' => $experience,
        ]);
    }

    public function recordChamberTemp(Request $request, $id)
    {
        $chamber = ColdChamber::findOrFail($id);

        $validated = $request->validate([
            'temperature_c' => 'required|numeric',
            'humidity_pct' => 'nullable|numeric|min:0|max:100',
        ]);

        $updated = $this->chamberService->recordChamberReading(
            $chamber,
            (float) $validated['temperature_c'],
            isset($validated['humidity_pct']) ? (float) $validated['humidity_pct'] : null
        );

        return response()->json([
            'data' => $updated,
            'meta' => [
                'success' => true,
                'message' => "Pembacaan suhu {$updated->name} berhasil diperbarui ({$updated->current_temp_c}°C - Status: {$updated->status})",
            ],
        ]);
    }

    public function inventoryFefo(Request $request): Response
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();

        $query = ColdInventoryBatch::with('chamber')
            ->orderBy('expired_at', 'asc')
            ->orderBy('id', 'asc');

        if ($request->filled('qc_status') && $request->qc_status !== 'ALL') {
            $query->where('qc_status', $request->qc_status);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('sku_code', 'like', "%{$s}%")
                    ->orWhere('sku_name', 'like', "%{$s}%")
                    ->orWhere('batch_lot_number', 'like', "%{$s}%");
            });
        }

        $batches = $query->paginate(20)->withQueryString();

        return Inertia::render($this->source . 'cold_chain/InventoryFefo', [
            'title' => 'Stok Batch & FEFO Allocation Engine',
            'batches' => $batches,
            'filters' => $request->only(['search', 'qc_status']),
            'experience' => $experience,
        ]);
    }

    public function reeferAssets(Request $request): Response
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();

        // 1. Trailers dengan Kompartemen Reefer
        $trailers = Trailer::with(['compartments.sensor'])
            ->has('compartments')
            ->orderBy('name')
            ->get();

        // 2. Registry Sensor IoT & Kalibrasi CDOB
        $sensors = ColdIoTSensor::orderBy('calibration_due_at', 'asc')->get()->map(function ($sensor) {
            $today = now()->startOfDay();
            $due = $sensor->calibration_due_at ? Carbon::parse($sensor->calibration_due_at)->startOfDay() : null;

            $status = 'VALID';
            $daysLeft = null;

            if ($due) {
                $daysLeft = (int) $today->diffInDays($due, false);
                if ($daysLeft < 0) {
                    $status = 'EXPIRED';
                } elseif ($daysLeft <= 30) {
                    $status = 'EXPIRING_SOON';
                }
            }

            $arr = $sensor->toArray();
            $arr['calibration_status'] = $status;
            $arr['days_until_calibration_due'] = $daysLeft;
            return $arr;
        });

        return Inertia::render($this->source . 'cold_chain/ReeferAssets', [
            'title' => 'Reefer Multi-Compartment & Registry Kalibrasi Sensor',
            'trailers' => $trailers,
            'sensors' => $sensors,
            'experience' => $experience,
        ]);
    }

    public function suggestFefo(Request $request)
    {
        $validated = $request->validate([
            'sku_code' => 'required|string|max:64',
            'requested_qty' => 'required|numeric|min:0.001',
            'temp_regime' => 'required|string|in:FROZEN,CHILLED,COOL_ROOM',
        ]);

        $suggestion = $this->fefoEngine->suggestFefoBatches(
            $validated['sku_code'],
            (float) $validated['requested_qty'],
            $validated['temp_regime']
        );

        return response()->json([
            'data' => $suggestion,
            'meta' => ['success' => true, 'message' => 'Rekomendasi alokasi FEFO berhasil dihitung'],
        ]);
    }

    public function allocateOrder(Request $request, $orderId)
    {
        $order = MovementOrder::findOrFail($orderId);

        $validated = $request->validate([
            'allocations' => 'required|array|min:1',
            'allocations.*.batch_id' => 'required|integer',
            'allocations.*.allocated_qty' => 'required|numeric|min:0.001',
            'allocations.*.reefer_compartment_id' => 'nullable|integer',
            'allocations.*.override_reason' => 'nullable|string|max:255',
        ]);

        try {
            $this->fefoEngine->allocateToOrder($order, $validated['allocations']);
            return response()->json([
                'meta' => ['success' => true, 'message' => 'Alokasi batch FEFO berhasil disimpan ke order'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'meta' => ['success' => false, 'message' => $e->getMessage()],
            ], 422);
        }
    }

    public function planLegs(Request $request, $orderId)
    {
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin() && !$user->isCompanyAdmin() && $user->hasAnyRole(['finance ocr officer', 'driver']) && !$user->hasAnyRole(['admin planner', 'dedicated fleet dispatcher', 'cold storage operator'])) {
            $msg = 'Akses ditolak: Role Anda tidak memiliki izin untuk merencanakan rute / multi-leg pengiriman.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        $order = MovementOrder::with('coldChainShipment')->findOrFail($orderId);
        $shipment = $order->coldChainShipment ?? abort(404, 'Data Cold Chain Shipment tidak ditemukan.');

        $validated = $request->validate([
            'legs' => 'required|array|min:1',
            'legs.*.leg_type' => 'required|string|in:FIRST_MILE,LINEHAUL,COLD_CROSS_DOCK,LAST_MILE',
            'legs.*.origin_label' => 'required|string|max:191',
            'legs.*.destination_label' => 'required|string|max:191',
            'legs.*.reefer_compartment_id' => 'nullable|integer',
            'legs.*.target_chamber_id' => 'nullable|integer',
        ]);

        try {
            $legs = $this->multiLegService->planLegs($shipment, $validated['legs']);
            return response()->json([
                'data' => $legs,
                'meta' => ['success' => true, 'message' => 'Rencana estafet multi-leg berhasil disimpan'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'meta' => ['success' => false, 'message' => $e->getMessage()],
            ], 422);
        }
    }

    public function startLegHandoff(Request $request, $legId)
    {
        $leg = ColdShipmentLeg::findOrFail($legId);
        $updated = $this->multiLegService->startHubHandoff($leg);

        return response()->json([
            'data' => $updated,
            'meta' => ['success' => true, 'message' => 'Proses serah terima dock (Thermal Shock Timer) dimulai'],
        ]);
    }

    public function completeLegHandoff(Request $request, $legId)
    {
        $leg = ColdShipmentLeg::with('shipment')->findOrFail($legId);

        $validated = $request->validate([
            'handoff_temp_c' => 'required|numeric',
            'next_compartment_id' => 'nullable|integer',
        ]);

        try {
            $updated = $this->multiLegService->completeHubHandoff(
                $leg,
                (float) $validated['handoff_temp_c'],
                isset($validated['next_compartment_id']) ? (int) $validated['next_compartment_id'] : null
            );

            return response()->json([
                'data' => $updated,
                'meta' => [
                    'success' => true,
                    'message' => "Serah terima dock selesai. Paparan suhu: {$updated->thermal_exposure_min} menit.",
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'meta' => ['success' => false, 'message' => $e->getMessage()],
            ], 422);
        }
    }
}
