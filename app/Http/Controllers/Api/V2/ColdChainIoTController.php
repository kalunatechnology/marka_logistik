<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\ApiBaseController;
use App\Models\Movement\MovementOrder;
use App\Services\Movement\ColdChainTelemetryService;
use Illuminate\Http\Request;

class ColdChainIoTController extends ApiBaseController
{
    public function __construct(
        private ColdChainTelemetryService $telemetryService
    ) {}

    public function record(Request $request)
    {
        $jwtUser = auth('api')->user() ?? auth()->user();
        $iotToken = $request->header('X-IoT-Token');
        $configuredToken = config('services.iot.telemetry_token');

        $tokenValid = !empty($configuredToken) && !empty($iotToken) && hash_equals((string) $configuredToken, (string) $iotToken);

        if (!$jwtUser && !$tokenValid) {
            return response()->json([
                'meta' => ['success' => false, 'message' => 'Unauthorized: JWT atau X-IoT-Token diperlukan.'],
            ], 401);
        }

        $validated = $request->validate([
            'movement_order_id' => 'required|integer|exists:movement_orders,id',
            'sensor_id' => 'nullable|string|max:64',
            'reading_stage' => 'nullable|string|in:PRE_COOLING,LOADING,IN_TRANSIT,UNLOADING,EPOD_HANDOFF',
            'temperature_c' => 'required|numeric',
            'humidity_pct' => 'nullable|numeric',
            'door_open' => 'nullable|boolean',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'recorded_at' => 'nullable|date',
        ]);

        $order = MovementOrder::withoutGlobalScopes()
            ->with(['profile', 'coldChainShipment'])
            ->findOrFail($validated['movement_order_id']);

        if ($jwtUser && !$jwtUser->isSuperAdmin() && (int) $order->company_id !== (int) $jwtUser->company_id) {
            return response()->json([
                'meta' => ['success' => false, 'message' => 'Akses ditolak: order milik perusahaan lain.'],
            ], 403);
        }

        if ($order->domain_category !== 'COLD_CHAIN_FOOD' && !$order->profile?->requires_temperature_monitoring) {
            return response()->json([
                'meta' => ['success' => false, 'message' => 'Endpoint telemetri IoT hanya untuk order Cold Chain.'],
            ], 422);
        }

        $log = $this->telemetryService->record($order, $validated);

        return response()->json([
            'data' => $log,
            'meta' => [
                'success' => true,
                'message' => $log->is_excursion ? 'Temperature Excursion Terdeteksi!' : 'Telemetry Cold Chain tercatat',
            ],
        ]);
    }
}
