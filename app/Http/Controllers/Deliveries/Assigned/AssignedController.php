<?php

namespace App\Http\Controllers\Deliveries\Assigned;

use App\Actions\Options\GetDriverOptions;
use App\Actions\Options\GetLocationPoolOptions;
use App\Actions\Options\GetTrailerOptions;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\CreateDeliveryRequest;
use App\Http\Requests\Delivery\UpdateDeliveryRequest;
use App\Http\Resources\Deliveries\DeliveryListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\Driver;
use App\Models\TrailerCheck;
use App\Services\Deliveries\Assigned\AssignedService;
use App\Services\Firebase\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class AssignedController extends AdminBaseController
{
    private $assignedService;
    private $getTrailerOptions;
    private $getDriverOptions;
    private $getLocationPoolOptions;
    private $firebaseService;
    public function __construct(
        AssignedService $assignedService,
        GetDriverOptions $getDriverOptions,
        GetTrailerOptions $getTrailerOptions,
        GetLocationPoolOptions $getLocationPoolOptions,
        FirebaseService $firebaseService
    ) {
        $this->assignedService = $assignedService;
        $this->getDriverOptions = $getDriverOptions;
        $this->getTrailerOptions = $getTrailerOptions;
        $this->getLocationPoolOptions = $getLocationPoolOptions;
        $this->firebaseService = $firebaseService;
    }

    public function assignedIndex()
    {
        try {
            return Inertia::render($this->source . 'deliveries/assigned/Index', [
                "title" => "Pengiriman | Pengiriman yang ditugaskan",
                'additional' => [
                    "trailer_list" => $this->getTrailerOptions->handle(),
                    "driver_list" => $this->getDriverOptions->handle(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in assignedIndex: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createIndex()
    {
        $loadingLocation = $this->getLocationPoolOptions->handle(['loading']);
        $unloadingLocation = $this->getLocationPoolOptions->handle(['unloading']);
        $locationPools = $this->getLocationPoolOptions->handle([], true);
        return Inertia::render($this->source . 'deliveries/assigned/Form', [
            "title" => "Pengiriman | Tambah Penugasan",
            'additional' => [
                "trailer_list" => $this->getTrailerOptions->handle(),
                "driver_list" => $this->getDriverOptions->handle(),
                "loading_location_list" => $loadingLocation,
                "unloading_location_list" => $unloadingLocation,
                "location_pool_list" => $locationPools,
                "location_pools_full" => \App\Models\LocationPool::where('is_active', true)->get(['id', 'name', 'pool_type', 'latitude', 'longitude']),
                "operation_profiles" => \App\Models\OperationProfile::where('is_active', true)->pluck('name', 'code'),
                "trip_types" => [
                    'round_trip' => 'Pulang-Pergi (Round Trip)',
                    'one_way' => 'Sekali Jalan (One-Way)',
                    'backhaul' => 'Muatan Balik (Backhaul)',
                ],
            ]
        ]);
    }

    public function getData(Request $request)
    {
        // tambahkan try catch dan tampikan log nya ketika error 500
        try {
            $data = $this->assignedService->getData($request);
            $result = new DeliveryListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateDeliveryRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->assignedService->createData($request, $this->firebaseService);
            $result = new SubmitDefaultResource($data, 'Success create delivery data');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, UpdateDeliveryRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->assignedService->updateData($id, $request, $this->firebaseService);
            $result = new SubmitDefaultResource($data, 'Success update delivery data');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getTrailer(Request $request)
    {
        try {
            $currentTrailer = $request->trailer;
            $deliveryDate = $request->delivery_date;
            $options = $this->getTrailerOptions->handle(false, $deliveryDate)->toArray();

            if ($currentTrailer && !isset($options[$currentTrailer])) {
                $trailer = \App\Models\Trailer::find($currentTrailer);
                if ($trailer) {
                    $options[$trailer->id] = $trailer->plate_number;
                }
            }

            return $this->respond($options);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
    public function getDriver(Request $request)
    {
        try {
            $currentDriver = $request->driver;
            $currentAsistant = $request->assistant;
            $deliveryDate = $request->delivery_date;

            if ($currentDriver) {
                $options = $this->getDriverOptions->handle(false, $deliveryDate)->toArray();

                $driver = Driver::find($currentDriver);
                $assistant = Driver::find($currentAsistant);

                if ($driver) {
                    $options[$driver->id] = $driver->name;
                }

                if ($assistant) {
                    $options[$assistant->id] = $assistant->name;
                }

                $data = $options;
            } else {
                $data = $this->getDriverOptions->handle(false, $deliveryDate)->toArray();
            }

            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getAssistantDriver($selectedDriver, Request $request)
    {
        try {

            $currentAsistant = $request->assistant;
            $currentDriver = $request->driver;

            if ($currentAsistant) {
                $dataDriver = Driver::where('id', '!=', $selectedDriver)->where('is_active_work', false)->get();

                // add current driver to the list
                $assistant = Driver::where('id', $currentAsistant)->first();
                $driver = Driver::where('id', $currentDriver)->first();

                if ($assistant) {
                    if ($currentAsistant == $assistant->id && $selectedDriver == $driver->id) {
                        $dataDriver->push($assistant);
                    }

                    if ($currentDriver == $driver->id && $selectedDriver == $assistant->id) {
                        $dataDriver->push($driver);
                    }

                    if ($selectedDriver != $assistant->id && $selectedDriver != $driver->id) {
                        $dataDriver->push($assistant);
                        $dataDriver->push($driver);
                    }
                }

                $data = [];
                foreach ($dataDriver as $item) {
                    $data[$item->id] = $item['name'];
                }
            } else {
                $data = Driver::where('id', '!=', $selectedDriver)->where('is_active_work', false)->pluck('name', 'id');
            }

            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            DB::beginTransaction();
            $data = $this->assignedService->deleteData($id);

            $result = new SubmitDefaultResource($data, 'Success delete delivery data');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
