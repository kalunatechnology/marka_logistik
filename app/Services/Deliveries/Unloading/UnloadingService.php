<?php

namespace App\Services\Deliveries\Unloading;

use App\Models\CarUnit;
use App\Models\CarUnitEquipment;
use App\Models\CheckCarUnitEquipment;
use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use App\Models\Delivery;
use App\Models\DeliveryCheckSideCarUnitPosition;
use App\Models\DeliveryCheckSideCarUnitPositionAnswer;
use App\Models\DeliveryPool;
use App\Models\LoadingDetail;
use App\Services\FileServices;
use Illuminate\Support\Facades\Auth;

class UnloadingService
{
    public function create($delivery_id, $request)
    {
        $delivery = Delivery::findOrFail($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $loadingDetail = LoadingDetail::findOrFail($request->loading_detail_id);
        if (!$loadingDetail) {
            throw new \Exception('Loading Detail not found');
        }

        $fileService = new FileServices();
        $outcome = $request->delivery_outcome ?? 'delivered_full';
        $podPhotoPath = $request->hasFile('pod_photo')
            ? $fileService->uploadFile($request->file('pod_photo'), 'delivery/unloading-pod')
            : null;
        $podSjkbPath = $request->hasFile('pod_sjkb')
            ? $fileService->uploadFile($request->file('pod_sjkb'), 'delivery/unloading-sjkb')
            : null;
        $signaturePath = $request->hasFile('recipient_signature')
            ? $fileService->uploadFile($request->file('recipient_signature'), 'delivery/unloading-signature')
            : ($request->recipient_signature_path ?? null);

        $unloading = $loadingDetail->unloading()->create([
            'delivery_id' => $delivery_id,
            'pic_author' => Auth::id() ?? auth('api')->id() ?? 1,
            'pic_coordinator' => $request->pic_coordinator ?? Auth::id() ?? auth('api')->id() ?? 1,
            'unloading_in' => $request->unloading_in ?? now(),
            'unloading_out' => $request->unloading_out ?? now(),
            'nvdc_time' => $request->unloading_out ?? now(), // deprecated
            'status' => !in_array($outcome, ['rejected', 'failed_attempt']),
            'delivery_outcome' => $outcome,
            'recipient_name' => $request->recipient_name,
            'recipient_role' => $request->recipient_role,
            'recipient_signature_path' => $signaturePath,
            'pod_photo_path' => $podPhotoPath,
            'pod_sjkb_path' => $podSjkbPath,
            'failure_reason_code' => $request->failure_reason_code,
            'exception_note' => $request->exception_note,
        ]);

        $isUnloaded = !in_array($outcome, ['rejected', 'failed_attempt']);

        // check car unit equipments
        foreach (($request->checkCarUnitEquipments ?? []) as $checkCar) {
            $carUnit = CarUnit::find($checkCar['car_unit_id']);
            if ($carUnit) {
                $carUnit->update([
                    'is_unloaded' => $isUnloaded,
                    'quantity_delivered' => $checkCar['quantity_delivered'] ?? ($isUnloaded ? $carUnit->quantity_loaded : 0),
                    'quantity_damaged' => $checkCar['quantity_damaged'] ?? 0,
                ]);

                if (($delivery->operation_profile ?? 'CAR_CARRIER') === 'CAR_CARRIER') {
                    $carUnitEquipments = CarUnitEquipment::where('status', true)->get();
                    foreach ($carUnitEquipments as $carUnitEquipment) {
                        $checkCarUnitEquipment = new CheckCarUnitEquipment([
                            'car_unit_id' => $carUnit->id,
                            'car_unit_equipment_id' => $carUnitEquipment->id,
                            'answer' => $checkCar[$carUnitEquipment->field] ?? 0,
                        ]);

                        $unloading->checkCarUnitEquipments()->save($checkCarUnitEquipment);
                    }
                }
            }
        }

        // Store the check car unit side only for CAR_CARRIER when equipment checks exist
        if (($delivery->operation_profile ?? 'CAR_CARRIER') === 'CAR_CARRIER' && !empty($request->checkCarUnitEquipments)) {
            $this->storeCheckCarUnitSide($delivery, $request->checkCarUnitEquipments, $loadingDetail);
        }

        $shipmentStatus = match ($outcome) {
            'delivered_partial' => 'partially_delivered',
            'rejected', 'failed_attempt' => 'failed',
            default => 'delivered',
        };

        $prevShipmentStatus = $loadingDetail->shipment_status;
        $loadingDetail->update([
            'is_finished' => $isUnloaded ? ($request->is_finished ?? true) : false,
            'finished_at' => $isUnloaded ? now() : null,
            'shipment_status' => $shipmentStatus,
        ]);

        if ($isUnloaded && $loadingDetail->destination_unloading_id) {
            DeliveryPool::where('id', $loadingDetail->destination_unloading_id)->update([
                'status_pool' => true,
                'stop_status' => 'completed',
                'checked_date' => now(),
                'actual_departure_at' => now(),
            ]);
        }

        \App\Services\Deliveries\TrackingEventService::record(
            $delivery->id,
            $isUnloaded ? 'UNLOADING_POD_COMPLETED' : 'DELIVERY_FAILED',
            $isUnloaded ? 'Pembongkaran & e-POD Selesai' : 'Pengiriman Gagal / Ditolak',
            $request->exception_note ?? ('Status e-POD: ' . $outcome),
            $loadingDetail->destination_unloading_id,
            $loadingDetail->id,
            null,
            null,
            ['delivery_outcome' => $outcome, 'recipient_name' => $request->recipient_name]
        );
        \App\Services\Deliveries\TrackingEventService::recordStatusHistory(
            'LoadingDetail',
            $loadingDetail->id,
            $prevShipmentStatus,
            $shipmentStatus,
            null,
            $request->failure_reason_code
        );

        return $unloading;
    }

    public function storeCheckCarUnitSide($delivery, $request, $loadingDetail)
    {

        $fileService = new FileServices();

        // multi unloading
        $loadingPool = DeliveryPool::where('delivery_id', $delivery->id)->where('id', $loadingDetail->destination_unloading_id)->first();
        if (!$loadingPool) {
            throw new \Exception('Loading Pool not found');
        }

        $checkCarUnitSide = CheckSideCarUnit::all();
        $checkCarUnitSidePosition = CheckSideCarUnitIndicator::all();

        foreach ($request as $data) {
            $image1 = null;
            $image2 = null;

            $carUnit = CarUnit::find($data['car_unit_id']);
            if (!$carUnit) {
                throw new \Exception('Car unit not found');
            }

            if ($data['cek_side_image_note_1']) {
                $image1 = $fileService->uploadFile($data['cek_side_image_note_1'], "delivery/check-side-car-unit");
            }

            if ($data['cek_side_image_note_2']) {
                $image2 = $fileService->uploadFile($data['cek_side_image_note_2'], "delivery/check-side-car-unit");
            }

            $deliveryCheckCarUnitSidePosition = DeliveryCheckSideCarUnitPosition::create([
                'delivery_id' => $delivery->id,
                'delivery_pool_id' => $loadingPool->id,
                'car_unit_id' => $carUnit->id,
                'checked_by' => Auth::user()->id,
                'latitude' => $loadingPool->locationPool->latitude,
                'longitude' => $loadingPool->locationPool->longitude,
                'status' => true,
                'note' => $data['cek_side_note'],
                'image_1_path' => $image1 ?? null,
                'image_2_path' => $image2 ?? null,
            ]);


            foreach ($checkCarUnitSide as $side) {
                foreach ($checkCarUnitSidePosition as $indicator) {
                    try {
                        DeliveryCheckSideCarUnitPositionAnswer::create([
                            'delivery_check_side_car_unit_position_id' => $deliveryCheckCarUnitSidePosition->id,
                            'check_side_car_unit_id' => $side->id,
                            'check_side_car_unit_indicator_id' => $indicator->id,
                            'answer' => $data['cek_side'][$side->field_name][$indicator->field_name] === 'true' ? 1 : 0,
                        ]);
                    } catch (\Illuminate\Database\QueryException $e) {
                        throw new \Exception($e->getMessage());
                    }
                }
            }
        }

        return true;
    }
}
