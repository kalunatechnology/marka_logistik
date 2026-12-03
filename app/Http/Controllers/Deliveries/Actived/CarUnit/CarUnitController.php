<?php

namespace App\Http\Controllers\Deliveries\Actived\CarUnit;

use App\Actions\Options\GetCarColorOptions;
use App\Actions\Options\GetCarOptions;
use App\Actions\Options\GetCarTypeOptions;
use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\CarUnit\CreateCarUnitRequest;
use App\Http\Resources\Deliveries\CarUnit\CarUnitListResource;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Deliveries\Actived\ActivedService;
use App\Services\Deliveries\Actived\CarUnit\CarUnitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CarUnitController extends AdminBaseController
{
    private $carUnitService;
    private $activedService;
    private $getDeliveryDetailMenu;
    private $getCarOption;
    private $getCarTypeOptions;
    private $getCarColorOptions;
    public function __construct(
        CarUnitService $carUnitService,
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        ActivedService $activedService,
        GetCarOptions $getCarOption,
        GetCarTypeOptions $getCarTypeOptions,
        GetCarColorOptions $getCarColorOptions
    ) {
        $this->carUnitService = $carUnitService;
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->activedService = $activedService;

        $this->getCarOption = $getCarOption;
        $this->getCarTypeOptions = $getCarTypeOptions;
        $this->getCarColorOptions = $getCarColorOptions;
    }

    public function carUnitIndex($id)
    {
        $delivery = $this->activedService->getById($id);
        $deliveryResource = new DeliveryResource($delivery);
        return Inertia::render($this->source . 'deliveries/actived/car-unit/Index', [
            "title" => 'Data Car Unit',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'id' => $id,
                'delivery' => $deliveryResource,
                "cars_options" => $this->getCarOption->handle(),
            ]
        ]);
    }

    public function getData(Request $request, $id)
    {
        try {
            $data = $this->carUnitService->getDataByDeliveryId($id, $request);
            $result = new CarUnitListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function store(CreateCarUnitRequest $request, $id)
    {
        try {
            $data = $this->carUnitService->createCarUnit($id, $request);
            $result = new SubmitDefaultResource($data, 'Success Add Unit');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function update(CreateCarUnitRequest $request, $id)
    {
        try {
            $data = $this->carUnitService->update($id, $request);
            $result = new SubmitDefaultResource($data, 'Success Update Unit');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            DB::beginTransaction();
            $data = $this->carUnitService->delete($id);
            $result = new SubmitDefaultResource($data, 'Success Delete Unit');
            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getCarTypeOptions($car_id)
    {
        return $this->getCarTypeOptions->handle($car_id);
    }

    public function getCarColorOptions($car_id, Request $request)
    {

        if ($request->has('car_type_id')) {
            $car_type_id = $request->car_type_id;
        } else {
            $car_type_id = null;
        }
        return $this->getCarColorOptions->handle($car_id, $car_type_id);
    }
}
