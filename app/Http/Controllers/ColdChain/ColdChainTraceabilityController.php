<?php

namespace App\Http\Controllers\ColdChain;

use App\Http\Controllers\Controller;
use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\ColdChain\ColdRecallCampaign;
use App\Models\Movement\MovementOrder;
use App\Services\ColdChain\CapaDispositionService;
use App\Services\ColdChain\ColdRecallEngine;
use App\Services\ColdChain\LotGenealogyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ColdChainTraceabilityController extends Controller
{
    public function __construct(
        protected LotGenealogyService $genealogyService,
        protected ColdRecallEngine $recallEngine,
        protected CapaDispositionService $dispositionService
    ) {}

    public function index(Request $request): Response
    {
        $lot = trim((string) $request->query('lot', ''));

        $genealogyData = null;
        if (!empty($lot)) {
            $genealogyData = $this->genealogyService->traceLot($lot);
        }

        $activeBatches = ColdInventoryBatch::select('batch_lot_number', 'sku_code', 'sku_name', 'qc_status', 'expired_at')
            ->distinct()
            ->latest('id')
            ->take(15)
            ->get();

        $recentCampaigns = ColdRecallCampaign::with('initiator')
            ->latest()
            ->take(10)
            ->get();

        return Inertia::render('admin/cold_chain/Traceability', [
            'initialLot' => $lot,
            'genealogyData' => $genealogyData,
            'activeBatches' => $activeBatches,
            'recentCampaigns' => $recentCampaigns,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'lot' => 'required|string',
        ]);

        $result = $this->genealogyService->traceLot($request->input('lot'));

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function initiateRecall(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isCompanyAdmin() && !$user->hasRole('cold chain qa officer') && !$user->can('initiate_product_recall'))) {
            $msg = 'Akses ditolak: Hanya QA / QC & CAPA Officer atau Company Admin yang berhak menginisiasi Product Recall.';
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        $validated = $request->validate([
            'batch_lot_number' => 'required|string|max:100',
            'severity' => 'required|string|in:CLASS_I_CRITICAL,CLASS_II_HIGH,CLASS_III_ADVISORY',
            'reason' => 'required|string|min:5',
        ]);

        $campaign = $this->recallEngine->initiateRecall(
            batchLotNumber: $validated['batch_lot_number'],
            severity: $validated['severity'],
            reason: $validated['reason']
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Kampanye penarikan {$campaign->recall_code} berhasil diinisiasi.",
                'data' => $campaign,
            ]);
        }

        return redirect()->back()->with('success', "Kampanye penarikan {$campaign->recall_code} berhasil diinisiasi.");
    }

    public function recordDisposition(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isCompanyAdmin() && !$user->hasRole('cold chain qa officer') && !$user->can('approve_capa_disposition'))) {
            $msg = 'Akses ditolak: Hanya QA / QC & CAPA Officer atau Company Admin yang berhak mencatat Disposisi CAPA.';
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        $order = MovementOrder::with('coldChainShipment')->findOrFail($orderId);
        $shipment = $order->coldChainShipment;

        if (!$shipment) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Shipment Cold Chain tidak ditemukan untuk order ini.'], 404);
            }
            return redirect()->back()->with('error', 'Shipment Cold Chain tidak ditemukan.');
        }

        $validated = $request->validate([
            'decision' => 'required|string|in:RELEASE_WITH_DEVIATION,RE_INSPECT_LAB,QUARANTINE_HOLD,DESTROY_COD',
            'root_cause_category' => 'required|string|in:REEFER_MECHANICAL,DOOR_PROTOCOL,DOCK_DELAY,SENSOR_DRIFT,PACKAGING,OTHER',
            'root_cause_detail' => 'required|string|min:5',
            'corrective_action' => 'required|string|min:5',
            'preventive_action' => 'required|string|min:5',
            'disposed_qty' => 'nullable|numeric|min:0',
            'movement_exception_id' => 'nullable|integer',
            'cold_recall_campaign_id' => 'nullable|integer',
        ]);

        $disposition = $this->dispositionService->recordDisposition($shipment, $validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Keputusan disposisi CAPA berhasil dicatat.',
                'data' => $disposition,
            ]);
        }

        return redirect()->back()->with('success', 'Keputusan disposisi CAPA berhasil dicatat.');
    }
}
