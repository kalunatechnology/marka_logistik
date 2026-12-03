<?php

namespace App\Http\Controllers\Deliveries\Actived\Pool;

use App\Actions\Options\GetLocationPoolOptions;
use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\Pool\CreatePoolRequest;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\Deliveries\Pools\PoolListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Deliveries\Actived\ActivedService;
use App\Services\Deliveries\Actived\Pool\PoolService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PoolController extends AdminBaseController
{
    private $getDeliveryDetailMenu;
    private $poolService;
    private $activedService;
    private $getLocationPoolOptions;
    public function __construct(
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        GetLocationPoolOptions $getLocationPoolOptions,
        PoolService $poolService,
        ActivedService $activedService
    ) {
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->poolService = $poolService;
        $this->activedService = $activedService;
        $this->getLocationPoolOptions = $getLocationPoolOptions;
    }

    public function poolIndex($id)
    {
        $delivery = $this->activedService->getById($id);
        $deliveryResource = new DeliveryResource($delivery);
        $locationPools = $this->getLocationPoolOptions->handle([], true);
        return Inertia::render($this->source . 'deliveries/actived/pool/Index', [
            "title" => 'Data Pool',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'id' => $id,
                'delivery' => $deliveryResource,
                "location_pool_list" => $locationPools
            ]
        ]);
    }

    public function getData(Request $request, $id)
    {
        try {
            $data = $this->poolService->getPoolByDeliveryId($id, $request);
            $result = new PoolListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function store(CreatePoolRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            $data = $this->poolService->create($id, $request);
            $result = new SubmitDefaultResource($data, 'Success Create Delivery Route');
            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function update(CreatePoolRequest $request, $id, $delivery_pool_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->poolService->update($id, $delivery_pool_id, $request);
            $result = new SubmitDefaultResource($data, 'Success Update Delivery Route');
            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function delete($id, $delivery_pool_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->poolService->delete($id, $delivery_pool_id);
            $result = new SubmitDefaultResource($data, 'Success Delete Delivery Route');
            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
