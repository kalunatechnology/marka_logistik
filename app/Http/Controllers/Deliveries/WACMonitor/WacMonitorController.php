<?php

namespace App\Http\Controllers\Deliveries\WACMonitor;

use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\Deliveries\WAC\DeliveryTrailerCheckResource;
use App\Http\Resources\Deliveries\WAC\WacMonitorListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use App\Models\DeliveryPool;
use App\Services\Deliveries\Actived\ActivedService;
use App\Services\Deliveries\WAC\WacMonitorService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WacMonitorController extends AdminBaseController
{
    private $getDeliveryDetailMenu;
    private $activedService;
    private $wacMonitorService;
    public function __construct(
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        ActivedService $activedService,
        WacMonitorService $wacMonitorService
    ) {
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->activedService = $activedService;
        $this->wacMonitorService = $wacMonitorService;
    }

    public function index($delivery_id): Response
    {
        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);

        return Inertia::render($this->source . "deliveries/wac-monitor/Index", [
            "title" => 'WAC Monitor',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource
            ]
        ]);
    }

    public function getData($delivery_id)
    {
        try {
            $data = $this->wacMonitorService->getData($delivery_id);
            $result = new WacMonitorListResource($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function detailTrailerCheck($delivery_id, $delivery_trailer_check_id)
    {
        $delivery = $this->activedService->getById($delivery_id);
        $trailerCheck = $this->wacMonitorService->getTrailerCheck($delivery_trailer_check_id);
        return Inertia::render($this->source . "deliveries/wac-monitor/DetailTrailerCheck", [
            "title" => 'WAC Trailer Check Detail',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => new DeliveryResource($delivery),
                'data' => new DeliveryTrailerCheckResource($trailerCheck, 'Success get trailer check detail in pool state')
            ]
        ]);
    }

    public function detailCarUnitCheck($delivery_id, $delivery_pool_id, $delivery_check_side_unit_id)
    {
        $delivery = $this->activedService->getById($delivery_id);
        $carUnitCheck = $this->wacMonitorService->getCarUnitCheck($delivery_id, $delivery_check_side_unit_id, $delivery_pool_id);
        $checkSideCarUnits = CheckSideCarUnit::all();
        $checkSideCarUnitIndicators = CheckSideCarUnitIndicator::all();
        $deliveryPool = DeliveryPool::find($delivery_pool_id);
        return Inertia::render($this->source . "deliveries/wac-monitor/DetailCarUnitCheck", [
            "title" => 'WAC Car Unit Check Detail',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => new DeliveryResource($delivery),
                'data' => $carUnitCheck,
                'check_side_param' => $checkSideCarUnits,
                'check_side_indicator' => $checkSideCarUnitIndicators,
                'delivery_pool' => $deliveryPool
            ]
        ]);
    }

    public function deleteTrailerCheck($delivery_id, $delivery_trailer_check_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->wacMonitorService->deleteTrailerCheck($delivery_trailer_check_id);
            $result = new SubmitDefaultResource($data, 'Trailer check has been deleted');
            DB::commit();

            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
