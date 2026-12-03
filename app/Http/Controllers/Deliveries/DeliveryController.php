<?php

namespace App\Http\Controllers\Deliveries;

use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Deliveries\DeliveryPoolCheckMapResource;
use App\Http\Resources\Deliveries\GenerateLetterAssignedResource;
use App\Models\Delivery;
use App\Models\DeliveryPool;
use App\Models\Trailer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DeliveryController extends AdminBaseController
{

    public function deliveryComplated($id)
    {
        try {
            DB::beginTransaction();
            $delivery = Delivery::find($id);
            if (!$delivery) {
                throw new \Exception('Delivery not found');
            }

            if ($delivery->status == 'completed') {
                throw new \Exception('Delivery already completed');
            }

            $trailer = Trailer::find($delivery->trailer_id);
            if (!$trailer) {
                throw new \Exception('Trailer not found');
            }

            // Validate all SJKB/LoadingDetails are in terminal state before closing trip
            $pendingDetails = $delivery->loading?->loadingDetails
                ? $delivery->loading->loadingDetails->filter(function ($detail) {
                    return !$detail->is_finished && !in_array($detail->shipment_status, ['delivered', 'partially_delivered', 'returned', 'failed']);
                })
                : collect();

            if ($pendingDetails->isNotEmpty()) {
                throw new \Exception('Masih ada SJKB/dokumen pengiriman yang belum selesai dibongkar.');
            }

            $endOdometer = request('end_odometer_km');
            $prevStatus = $delivery->status;

            // change status delivery to completed
            $delivery->update([
                'status' => 'completed',
                'end_date' => Carbon::now()->format('Y-m-d H:i:s'),
                'end_odometer_km' => $endOdometer ?? $delivery->end_odometer_km,
            ]);

            $trailerUpdate = [
                'is_working' => 0,
                'operational_status' => 'available',
            ];
            if ($endOdometer) {
                $trailerUpdate['current_odometer_km'] = $endOdometer;
            }
            $trailer->update($trailerUpdate);

            // updated driver & assistant driver status to available
            $delivery->driver?->update([
                'is_active_work' => false
            ]);
            $delivery->assistantDriver?->update([
                'is_active_work' => false
            ]);

            \App\Services\Deliveries\TrackingEventService::record(
                $delivery->id,
                'TRIP_COMPLETED',
                'Perjalanan Selesai',
                'Pengiriman ' . $delivery->delivery_number . ' telah diselesaikan.',
                null,
                null,
                null,
                null,
                ['end_odometer_km' => $endOdometer]
            );
            \App\Services\Deliveries\TrackingEventService::recordStatusHistory('Delivery', $delivery->id, $prevStatus, 'completed');

            Log::info("Delivery Has Been Completed", ["data" => $delivery->delivery_number, "trailer"=> $trailer->is_working]);

            DB::commit();

            return $this->respond([
                'message' => 'Delivery completed'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function generateLetter($id)
    {
        $delivery = Delivery::with(['logDriverCheck.driverCheck', 'logDriverCheck.assistantDriverCheck'])->find($id);
        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery not found');
        }

        $result = new GenerateLetterAssignedResource($delivery);

        return Inertia::render($this->source . 'deliveries/GenerateLetter', [
            'title' => 'Generate Letter',
            'delivery' => $result,
        ]);
    }

    public function getAllDeliveryPool($id)
    {
        try {
            $deliveryPools = DeliveryPool::with('deliveryTrailerCheck', 'locationPool')
                ->where('delivery_id', $id)
                ->when(!request('all'), fn ($q) => $q->whereStatusPool(true))
                ->orderBy('order')
                ->get();
            $result = new DeliveryPoolCheckMapResource($deliveryPools);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function routePreview(\Illuminate\Http\Request $request)
    {
        try {
            $geo = new \App\Services\Routing\OpenSourceGeoService();
            $result = $geo->previewRoute($request->input('waypoints', []));
            return $this->respond(['data' => $result]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function routeOptimize(\Illuminate\Http\Request $request)
    {
        try {
            $geo = new \App\Services\Routing\OpenSourceGeoService();
            $result = $geo->optimizeSequence($request->input('waypoints', []));
            return $this->respond(['data' => $result]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function reverseGeocode(\Illuminate\Http\Request $request)
    {
        try {
            $geo = new \App\Services\Routing\OpenSourceGeoService();
            $result = $geo->reverseGeocode((float) $request->latitude, (float) $request->longitude);
            return $this->respond(['data' => $result]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
