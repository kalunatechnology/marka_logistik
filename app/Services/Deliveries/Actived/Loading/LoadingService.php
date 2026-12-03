<?php

namespace App\Services\Deliveries\Actived\Loading;

use App\Http\Resources\Deliveries\Loading\EditCarEquipmentResource;
use App\Models\CarUnit;
use App\Models\CarUnitEquipment;
use App\Models\CheckCarUnitEquipment;
use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use App\Models\Delivery;
use App\Models\DeliveryCheckSideCarUnitPosition;
use App\Models\DeliveryCheckSideCarUnitPositionAnswer;
use App\Models\DeliveryCheckSopAssistantDriver;
use App\Models\DeliveryCheckSopDriver;
use App\Models\DeliveryPool;
use App\Models\Loading;
use App\Models\LoadingDetail;
use App\Services\FileServices;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LoadingService
{
    public function getLoadingDetail($id)
    {
        return LoadingDetail::findOrFail($id);
    }

    public function getLoadingDetailwithCheckCarUnitEquipment($id, $delivery_id)
    {
        $loadingDetail = LoadingDetail::with(['carUnits.checkCarUnitEquipment.carUnitEquipment'])->findOrFail($id);
        $loadingPool = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'loading')->first();

        $checkCarUnitEquipments = $loadingDetail->carUnits->flatMap(function ($carUnit) {
            return $carUnit->checkCarUnitEquipment;
        });

        // Mengelompokkan data berdasarkan car_unit_id dan position_car
        $grouped = $checkCarUnitEquipments->groupBy(function ($item) {
            return $item->car_unit_id . '-' . $item->position_car;
        });

        $checkSideCarUnit = CheckSideCarUnit::all();
        $checkSideCarUnitIndicator = CheckSideCarUnitIndicator::all();
        $deliveryCheckCarUnitSidePosition = DeliveryCheckSideCarUnitPosition::with('answers')->get();

        // Membentuk struktur data yang diinginkans
        $structuredData = $grouped->map(function ($items) use ($checkSideCarUnit, $checkSideCarUnitIndicator, $deliveryCheckCarUnitSidePosition, $loadingPool) {

            $firstItem = $items->first();

            $deliveryCarUnitCheck = $deliveryCheckCarUnitSidePosition->where('car_unit_id', $firstItem->car_unit_id)->where('delivery_pool_id', $loadingPool->id)->first();

            $result = [
                'car_unit_id' => (string) $firstItem->car_unit_id,
                'position_car' => (string) $firstItem->carUnit->unit_position,
                'cek_side_note' => $deliveryCarUnitCheck->note ?? '',
                'cek_side_image_note_1' => "",
                'cek_side_image_note_2' => "",
                'cek_side_image_note_1_preview' => $deliveryCarUnitCheck->image_1_path ? config('app.file_upload_endpoint') . $deliveryCarUnitCheck->image_1_path : null,
                'cek_side_image_note_2__preview' => $deliveryCarUnitCheck->image_1_path ? config('app.file_upload_endpoint') . $deliveryCarUnitCheck->image_2_path : null,
            ];

            foreach ($items as $item) {
                $equipmentName = $item->carUnitEquipment->field;

                $deliveryCheckCarUnitSidePositionData = $deliveryCheckCarUnitSidePosition->where('car_unit_id', $item->car_unit_id)->where('delivery_pool_id', $loadingPool->id)->first();

                $result[$equipmentName] = (bool) $item->answer   ? 1 : 0;

                foreach ($checkSideCarUnit as $side) {
                    $result['cek_side'][$side->field_name] = [];
                    foreach ($checkSideCarUnitIndicator as $indicator) {

                        $answer = $deliveryCheckCarUnitSidePositionData->answers->where('check_side_car_unit_id', $side->id)
                            ->where('check_side_car_unit_indicator_id', $indicator->id)
                            ->first();

                        $result['cek_side'][$side->field_name][$indicator->field_name] = $answer ? ($answer->answer ? true : false) : false;
                    }
                }
            }

            return $result;
        })->values()->toArray();

        return $structuredData;
    }

    public function getAllCarUnitEquipment()
    {
        return CarUnitEquipment::all();
    }

    public function getDataByDeliveryId($id)
    {
        $delivery = Delivery::findOrFail($id);

        $loading_id = $delivery->loading->id ?? null;
        $loadingDetails = LoadingDetail::where('loading_id', $loading_id)
            ->when(request('search'), function ($query, $search) {
                $query->where('travel_letter_number', '!=', $search);
            })
            ->paginate(10);
        // dd($loadingDetails);


        return $loadingDetails;
    }

    // get all car unit
    public function getAllCarUnit($id)
    {
        return CarUnit::where('delivery_id', $id)->pluck('name', 'id');
    }

    public function checkLoadingExist($id)
    {
        $loading = Loading::where('delivery_id', $id)->first();
        return $loading;
    }

    public function store($id, $request)
    {
        $delivery = Delivery::findOrFail($id);

        if (!$delivery->loading) {
            $loading = Loading::create([
                'pic_author' => Auth::user()->id,
                'pic_coordinator' => $request->pic_coordinator,
                'delivery_id' => $id,
                'loading_in' => $request->loading_in,
                'loading_out' => $request->loading_out,
            ]);
        } else {
            $loading = $delivery->loading;
        }

        // check destination unloading has been registered or not
        $destinationUnloading = LoadingDetail::where('destination_unloading_id', $request->destination_unloading_id)
            ->where('loading_id', $loading->id)->first();

        if ($destinationUnloading) {
            throw new \Exception('Destination unloading has been registered');
        }

        // validate the unit has been registered in another loading detail or not
        foreach ($request->checkCarUnitEquipments as $checkCar) {
            $carUnit = CarUnit::find($checkCar['car_unit_id']);
            if ($carUnit) {
                if ($carUnit->loading_detail_id) {
                    throw new \Exception('Unit sudah terdaftar dalam sjkb lain');
                }

                if ($carUnit->is_unloaded) {
                    throw new \Exception('Unit sudah diunloading');
                }
            }
        }

        // Create a loading detail record
        $loading_detail = LoadingDetail::create([
            'loading_id' => $loading->id,
            'travel_letter_number' => $request->travel_letter_number,
            'destination_unloading_id' => $request->destination_unloading_id,
            'estimation_to_unloading' => $request->estimation_to_unloading,
        ]);

        // Iterate through the checkCarUnitEquipments request data
        foreach ($request->checkCarUnitEquipments as $checkCar) {
            $carUnit = CarUnit::find($checkCar['car_unit_id']);
            if ($carUnit) {
                // Update the car unit with the loading detail ID and unit position
                $carUnit->update([
                    'loading_detail_id' => $loading_detail->id,
                    'unit_position' => $checkCar['position_car']
                ]);

                $carUnitEquipments = CarUnitEquipment::where('status', true)->get();
                foreach ($carUnitEquipments as $carUnitEquipment) {
                    $checkCarUnitEquipment = new CheckCarUnitEquipment([
                        'car_unit_id' => $carUnit->id,
                        'car_unit_equipment_id' => $carUnitEquipment->id,
                        'answer' => (bool) $checkCar[$carUnitEquipment->field] ?? 0,
                    ]);

                    $loading_detail->checkCarUnitEquipments()->save($checkCarUnitEquipment);
                }
            }
        }

        // Store the check car unit side
        $this->storeCheckCarUnitSide($delivery, $request->checkCarUnitEquipments);

        return $loading_detail;
    }

    public function  update($request, $id, $ld_id)
    {
        $loadingDetail = LoadingDetail::findOrFail($ld_id);
        $loading = $loadingDetail->loading;

        if ($loadingDetail->is_finished) {
            throw new \Exception('SJKB sudah selesai, tidak bisa diubah');
        }

        // check destination unloading has been registered or not
        $destinationUnloading = LoadingDetail::where('destination_unloading_id', $request->destination_unloading_id)
            ->where('loading_id', $loading->id)->whereNotIn('id', [$ld_id])->first();

        if ($destinationUnloading) {
            throw new \Exception('Destination unloading has been registered');
        }

        $loadingDetail->update([
            'travel_letter_number' => $request->travel_letter_number,
        ]);
        $loading->update([
            'pic_coordinator' => $request->pic_coordinator,
            'loading_in' => $request->loading_in,
            'loading_out' => $request->loading_out,
        ]);

        // Iterate through the checkCarUnitEquipments request data
        // menghapus semua pengecekan car unit baik equipment maupun side
        $carUnits = CarUnit::with(['checkCarUnitEquipment', 'deliveryCheckSideCarUnitPositions'])->where('loading_detail_id', $ld_id)->get();
        foreach ($carUnits as $carUnit) {
            foreach ($carUnit->checkCarUnitEquipment as $check) {
                $check->delete();
            }

            if ($carUnit->deliveryCheckSideCarUnitPosition) {
                foreach ($carUnit->deliveryCheckSideCarUnitPosition as $check) {
                    $check->delete();
                }
            }

            $carUnit->update([
                'loading_detail_id' => null,
                'unit_position' => null,
                'is_unloaded' => false,
            ]);
        }

        // Iterate through the checkCarUnitEquipments request data
        foreach ($request->checkCarUnitEquipments as $checkCar) {
            $carUnit = CarUnit::find($checkCar['car_unit_id']);
            if ($carUnit) {
                // Update the car unit with the loading detail ID and unit position
                $carUnit->update([
                    'loading_detail_id' => $loadingDetail->id,
                    'unit_position' => $checkCar['position_car'],
                    'is_unloaded' => false,
                ]);

                $carUnitEquipments = CarUnitEquipment::where('status', true)->get();
                foreach ($carUnitEquipments as $carUnitEquipment) {
                    $checkCarUnitEquipment = new CheckCarUnitEquipment([
                        'car_unit_id' => $carUnit->id,
                        'car_unit_equipment_id' => $carUnitEquipment->id,
                        'answer' => $checkCar[$carUnitEquipment->field] ?? 0,
                    ]);
                    $loadingDetail->checkCarUnitEquipments()->save($checkCarUnitEquipment);
                }
            }
        }

        $delivery = Delivery::findOrFail($loading->delivery_id);
        $this->updateCheckCarUnitSide($delivery, $request->checkCarUnitEquipments, $ld_id);

        return $loadingDetail;
    }

    public function storeCheckCarUnitSide($delivery, $request)
    {
        $fileService = new FileServices();
        $loadingPool = DeliveryPool::where('delivery_id', $delivery->id)->where('pool_type', 'loading')->first();

        // if loading pool not found
        if (!$loadingPool) {
            throw new \Exception('Loading pool not found');
        }

        $checkCarUnitSide = CheckSideCarUnit::all();
        $checkCarUnitSidePosition = CheckSideCarUnitIndicator::all();

        foreach ($request as $key => $data) {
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

            $carUnitCek = DeliveryCheckSideCarUnitPosition::where('car_unit_id', $carUnit->id)->where('delivery_pool_id', $loadingPool->id)->first();
            if ($carUnitCek) {
                throw new \Exception("Car unit $carUnit->chassis_number already checked");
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

    public function updateCheckCarUnitSide($delivery, $request)
    {
        $fileService = new FileServices();
        $loadingPool = DeliveryPool::where('delivery_id', $delivery->id)->where('pool_type', 'loading')->first();
        if (!$loadingPool) {
            throw new \Exception('Loading pool not found');
        }

        $checkCarUnitSide = CheckSideCarUnit::all();
        $checkCarUnitSidePosition = CheckSideCarUnitIndicator::all();

        foreach ($request as $data) {
            $carUnit = CarUnit::find($data['car_unit_id']);
            if (!$carUnit) {
                throw new \Exception('Car unit not found');
            }

            $deliveryCheckCarUnitSidePosition = DeliveryCheckSideCarUnitPosition::where('car_unit_id', $carUnit->id)
                ->where('delivery_pool_id', $loadingPool->id)->first();


            $body = [
                'delivery_id' => $delivery->id,
                'delivery_pool_id' => $loadingPool->id,
                'car_unit_id' => $carUnit->id,
                'checked_by' => Auth::user()->id,
                'latitude' => $loadingPool->locationPool->latitude,
                'longitude' => $loadingPool->locationPool->longitude,
                'status' => true,
                'note' => $data['cek_side_note'] ?? $deliveryCheckCarUnitSidePosition?->note ?? '',
                'image_1_path' => $deliveryCheckCarUnitSidePosition?->image_1_path ?? null,
                'image_2_path' => $deliveryCheckCarUnitSidePosition?->image_2_path ?? null,
            ];

            // PLEASE HANDLING DELETE IMAGE IF BEFORE HAS IMAGE & NEW IMAGE IS READY
            if ($data['cek_side_image_note_1']) {
                $body['image_1_path'] = $fileService->uploadFile($data['cek_side_image_note_1'], "delivery/check-side-car-unit");
            }

            if ($data['cek_side_image_note_2']) {
                $body['image_2_path'] = $fileService->uploadFile($data['cek_side_image_note_2'], "delivery/check-side-car-unit");
            }

            if ($deliveryCheckCarUnitSidePosition) {
                // throw new \Exception('Car unit #' . $carUnit->chassis_number . ' already checked');

                // break or continue
                // continue;
                $deliveryCheckCarUnitSidePosition->update($body);
            } else {
                $deliveryCheckCarUnitSidePosition = DeliveryCheckSideCarUnitPosition::create($body);
            }



            // $deliveryCheckCarUnitSidePosition->updateOrCreate([
            //     'car_unit_id' => $carUnit->id,
            //     'delivery_pool_id' => $loadingPool->id,
            // ], $body);

            // DeliveryCheckSideCarUnitPosition::updateOrCreate([
            //     'car_unit_id' => $carUnit->id,
            //     'delivery_pool_id' => $loadingPool->id,
            // ], $body);

            // delete all answer
            DeliveryCheckSideCarUnitPositionAnswer::where('delivery_check_side_car_unit_position_id', $deliveryCheckCarUnitSidePosition->id)->delete();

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

    public function delete($id)
    {
        $loadingDetail = LoadingDetail::findOrFail($id);
        $loading_id = $loadingDetail->loading_id;
        $loading = Loading::find($loading_id);
        $loadingPool = DeliveryPool::where('pool_type', 'loading')->first();

        if (!$loadingPool) {
            throw new \Exception('Loading pool not found');
        }

        // if sjkb/loading_detail is finished then can't delete
        if ($loadingDetail->is_finished) {
            throw new \Exception('SJKB ' . $loadingDetail->travel_letter_number . ' sudah selesai, tidak bisa dihapus');
        }

        $carUnit = CarUnit::where('loading_detail_id', $id)->get();
        // update field loading_detail_id to null
        foreach ($carUnit as $cu) {
            $cu->update([
                'loading_detail_id' => null,
                'unit_position' => null,
                'is_unloaded' => false,
            ]);

            DeliveryCheckSideCarUnitPosition::where('car_unit_id', $cu->id)
                ->forceDelete();
        }

        // check apakah masih ada loadingDetails di loading
        if (!$loading->loadingDetails()->exists()) {
            $loadingDetail->delete();
            $loadingDetail->loading->delete();
        } else {

            // if loadingDetails count is 1 then delete loading
            if ($loading->loadingDetails()->count() == 1) {
                $loading->delete();
            }

            $loadingDetail->forceDelete();
        }

        return $loadingDetail;
    }
}
