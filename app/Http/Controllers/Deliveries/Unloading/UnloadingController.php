<?php

namespace App\Http\Controllers\Deliveries\Unloading;

use App\Actions\Options\GetCoordinatorOption;
use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\Unloading\UnloadingRequest;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\Deliveries\Loading\LoadingDetailListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\CarUnit;
use App\Models\CarUnitEquipment;
use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use App\Models\Delivery;
use App\Models\LoadingDetail;
use App\Services\Deliveries\Actived\Loading\LoadingService;
use App\Services\Deliveries\Unloading\UnloadingService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class UnloadingController extends AdminBaseController
{
    private $getDeliveryDetailMenu;
    private $getCoordinatorOption;
    private $unloadingService;
    private $loadingService;

    public function __construct(
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        GetCoordinatorOption $getCoordinatorOption,
        LoadingService $loadingService,
        UnloadingService $unloadingService,
    ) {
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->getCoordinatorOption = $getCoordinatorOption;
        $this->unloadingService = $unloadingService;
        $this->loadingService = $loadingService;
    }


    public function unloadingIndex($id)
    {
        $delivery = Delivery::findOrFail($id);
        $deliveryResource = new DeliveryResource($delivery);
        return Inertia::render($this->source . 'deliveries/unloading/Index', [
            "title" => 'Data Unloading',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'id' => $id,
                'delivery' => $deliveryResource
            ]
        ]);
    }

    public function getData($id)
    {
        try {
            $data = $this->loadingService->getDataByDeliveryId($id);
            $result = new LoadingDetailListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function create($delivery_id, $loading_detail_id)
    {
        $delivery = Delivery::findOrFail($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);
        $loadingDelivery = LoadingDetail::findOrFail($loading_detail_id);
        $carUnits = CarUnit::where('loading_detail_id', $loading_detail_id)->with('car', 'carType', 'carColor')->get();

        return Inertia::render($this->source . 'deliveries/unloading/Form', [
            "title" => 'Buat Unloading',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource,
                'loading_detail' => $loadingDelivery,
                'car_units' => $carUnits,
                'coordinators' => $this->getCoordinatorOption->handle(),
                'carUnitEquipments' => CarUnitEquipment::all(),
                'carUnitCheck' => $this->getCarUnitSide(),
            ]
        ]);
    }

    public function store($delivery_id, UnloadingRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->unloadingService->create($delivery_id, $request);
            $result = new SubmitDefaultResource($data, 'Success Create Unloading Data');
            DB::commit();

            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    private function getCarUnitSide()
    {
        $data = CheckSideCarUnit::all();
        $carUnitCheckIndicator = CheckSideCarUnitIndicator::all();

        $result = [];
        foreach ($data as $key => $value) {
            $result[$key] = [
                'id' => $value->id,
                'name' => $value->name,
                'field_name' => $value->field_name,
                'indicators' => $carUnitCheckIndicator,
            ];
        }

        return $result;
    }
}
