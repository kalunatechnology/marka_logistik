<?php

namespace App\Http\Controllers\Deliveries\Actived\Loading;

use App\Actions\Options\GetCoordinatorOption;
use App\Actions\Options\GetDeliveryCarUnitOption;
use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\Loading\CreateLoadingRequest;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\Deliveries\Loading\EditLoadingResource;
use App\Http\Resources\Deliveries\Loading\LoadingDataResource;
use App\Http\Resources\Deliveries\Loading\LoadingDetailListResource;
use App\Http\Resources\Deliveries\Loading\LoadingDetailResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use App\Models\Delivery;
use App\Models\Loading;
use App\Models\LoadingDetail;
use App\Services\Deliveries\Actived\ActivedService;
use App\Services\Deliveries\Actived\Loading\LoadingService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LoadingController extends AdminBaseController
{
    private $loadingService;
    private $activedService;
    private $getDeliveryDetailMenu;
    private $getCoordinatorOption;
    private $getDeliveryCarUnitOption;
    public function __construct(
        GetCoordinatorOption $getCoordinatorOption,
        LoadingService $loadingService,
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        ActivedService $activedService,
        GetDeliveryCarUnitOption $getDeliveryCarUnitOption
    ) {
        $this->loadingService = $loadingService;
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->activedService = $activedService;
        $this->getCoordinatorOption = $getCoordinatorOption;
        $this->getDeliveryCarUnitOption = $getDeliveryCarUnitOption;
    }

    public function loadingIndex($id)
    {
        $delivery = $this->activedService->getById($id);
        // $delivery = Delivery::with([
        //     'loading',
        //     'driver',
        //     'assistantDriver',
        //     'trailer',
        //     'destinationLoading',
        //     'destinationUnloading',
        //     'deliveryPools.logDeliveryOperatorPool.operator' => function ($query) {
        //         $query->withTrashed();
        //     },
        //     'createdBy',
        //     'logDriverCheck'
        // ])->find($id);
        $deliveryResource = new DeliveryResource($delivery);

        return Inertia::render($this->source . 'deliveries/actived/loading/Index', [
            "title" => 'Data Loading',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'id' => $id,
                'delivery' => $deliveryResource,
                'carUnits' => $this->getDeliveryCarUnitOption->handle($id),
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

    public function create($id)
    {
        $delivery = $this->activedService->getById($id);
        $deliveryResource = new DeliveryResource($delivery);
        $loading = $this->loadingService->checkLoadingExist($id);

        if ($loading) {
            $loadingDetail = LoadingDetail::where('loading_id', $loading->id)->get();

            if ($loadingDetail->count() > 0 && $delivery->destinationUnloading->code != 'CTM') {
                return redirect()->back()->with('warning', 'SJKB tidak bisa di buat lebih dari 1 kali, tipe tujuan bukan custom');
            }
        }

        return Inertia::render($this->source . 'deliveries/actived/loading/form', [
            "title" => 'Create Loading',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'delivery' => $deliveryResource,
                'id' => $id,
                'coordinators' => $this->getCoordinatorOption->handle(),
                'carUnitEquipments' => $this->loadingService->getAllCarUnitEquipment(),
                'carUnits' => $this->getDeliveryCarUnitOption->handle($id, true),
                'loading' => $loading,
                'carUnitCheck' => $this->getCarUnitSide(),
            ]
        ]);
    }

    public function store($id, CreateLoadingRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->loadingService->store($id, $request);
            $result = new SubmitDefaultResource($data, 'Success Create Loading Data');
            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getLoadingExistData($id)
    {
        try {
            $loading = Loading::where('delivery_id', $id)->first();

            if (!$loading) {
                return $this->respond([
                    'data' => null,
                    'message' => 'Current loading not found'
                ]);
            }

            $result = new LoadingDataResource($loading);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function edit($id, $ld_id)
    {
        $delivery = $this->activedService->getById($id);
        $deliveryResource = new DeliveryResource($delivery);
        $loading_detail = $this->loadingService->getLoadingDetail($ld_id);
        $result = new EditLoadingResource($loading_detail);
        $checkCarUniEquipments = $this->loadingService->getLoadingDetailwithCheckCarUnitEquipment($ld_id, $id);


        return Inertia::render($this->source . 'deliveries/actived/loading/form', [
            "title" => 'Update Car Unit',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'delivery' => $deliveryResource,
                'id' => $id,
                'ld_id' => $ld_id,
                'coordinators' => $this->getCoordinatorOption->handle(),
                'carUnitEquipments' => $this->loadingService->getAllCarUnitEquipment(),
                'carUnits' => $this->getDeliveryCarUnitOption->handle($id),
                'carUnitCheck' => $this->getCarUnitSide(),
            ],
            "data" => $result,
            "checkCarUniEquipments" => $checkCarUniEquipments,
        ]);
    }

    public function update(CreateLoadingRequest $request, $id, $ld_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->loadingService->update($request, $id, $ld_id);
            $result = new SubmitDefaultResource($data, 'Success Edit Loading Data');
            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            DB::beginTransaction();
            $data = $this->loadingService->delete($id);
            $result = new SubmitDefaultResource($data, 'Success Delete SJKB');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getCarUnitSide()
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

    public function generateLetter($id, $ld_id)
    {
        // this page for print letter
        $delivery = $this->activedService->getById($id);
        $deliveryResource = new DeliveryResource($delivery);
        $loading = $this->loadingService->checkLoadingExist($id);
        $loading_detail = new LoadingDetailResource($this->loadingService->getLoadingDetail($ld_id));

        return Inertia::render($this->source . 'deliveries/actived/loading/GenerateLetter', [
            "additional" => [
                'delivery' => $deliveryResource,
                'loading' => $loading,
                'loading_detail' => $loading_detail,
            ]
        ]);
    }
}
