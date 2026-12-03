<?php

namespace App\Http\Controllers\Deliveries\Actived\TrailerChecks;

use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\TrailerCheck\CreateCheckLoadingRequest;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\Deliveries\Loading\LoadingDetailListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\Delivery;
use App\Models\DeliveryPool;
use App\Models\LoadingDetail;
use App\Services\Deliveries\Actived\ActivedService;
use App\Services\Deliveries\Actived\Loading\LoadingService;
use App\Services\Deliveries\Actived\TrailerChecks\TrailerCheckService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TrailerCheckController extends AdminBaseController
{
    private $trailerCheckService;
    private $activedService;
    private $getDeliveryDetailMenu;
    private $loadingService;
    public function __construct(
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        ActivedService $activedService,
        TrailerCheckService $trailerCheckService,
        LoadingService $loadingService,
    ) {
        $this->trailerCheckService = $trailerCheckService;
        $this->activedService = $activedService;
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->loadingService = $loadingService;
    }

    public function checkLoading($delivery_id)
    {
        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);

        // Check if loading pool has been checked
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) throw new \Exception('Delivery not found', 404);

        $pool = $delivery->deliveryPools()->where('pool_type', 'loading')->first();
        if (!$pool) throw new \Exception('Delivery not have loading pool', 404);

        if ($pool->status_pool == 1) {
            return redirect()->route('deliveries.detail.wac-monitor.trailer-check', ['id' => $delivery_id, 'delivery_trailer_check_id' => $pool->deliveryTrailerCheck->id]);
        }

        return Inertia::render($this->source . "deliveries/actived/trailer-checks/Loading", [
            "title" => 'Trailer Check Loading',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource
            ]
        ]);
    }

    public function indexCheckUnloading($delivery_id)
    {
        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);
        return Inertia::render($this->source . "deliveries/actived/trailer-checks/IndexUnloading", [
            "title" => 'Unloading Trailer Check',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource
            ]
        ]);
    }

    public function getLoadingDetail($id)
    {
        try {
            $data = $this->loadingService->getDataByDeliveryId($id);
            $result = new LoadingDetailListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function checkUnloading($delivery_id, $loading_detail_id)
    {
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) throw new \Exception('Delivery not found', 404);

        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);

        $loadingDetail = LoadingDetail::find($loading_detail_id);
        if (!$loadingDetail) throw new \Exception('Loading detail not found', 404);

        // Check if loading pool has been checked

        $deliveryPool = DeliveryPool::where('id', $loadingDetail->destination_unloading_id)->first();
        if ($deliveryPool->status_pool == 1) {
            return redirect()->back()->with('warning', 'This pool has been checked');
        }

        return Inertia::render($this->source . "deliveries/actived/trailer-checks/Unloading", [
            "title" => 'Trailer Check Unloading',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource,
                'loading_detail' => $loadingDetail
            ]
        ]);
    }

    public function checkReturn($delivery_id)
    {
        // Check if loading pool has been checked
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) throw new \Exception('Delivery not found', 404);

        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);

        // Kepulangan Pool
        $pool = $delivery->deliveryPools()->where('pool_type', 'pulang')->first();
        if (!$pool) {
            return redirect()->back()->with('warning', 'Pool kepulangan tidak terdaftar pada perjalanan');
        }

        if ($pool->status_pool == 1) {
            return redirect()->route('deliveries.detail.wac-monitor.trailer-check', ['id' => $delivery_id, 'delivery_trailer_check_id' => $pool->deliveryTrailerCheck->id]);
        }

        return Inertia::render($this->source . "deliveries/actived/trailer-checks/Kepulangan", [
            "title" => 'Trailer Check Return',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource
            ]
        ]);
    }

    public function storeCheckLoading(CreateCheckLoadingRequest $request, $delivery_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerCheckService->storeCheck($delivery_id, $request, 'loading');
            $result = new SubmitDefaultResource($data, 'Success create trailer check loading');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function storeCheckUnloading(CreateCheckLoadingRequest $request, $delivery_id, $loading_detail_id)
    {
        try {
            DB::beginTransaction();
            $loadingDetail = LoadingDetail::find($loading_detail_id);
            if (!$loadingDetail) throw new \Exception('Loading detail not found', 404);

            $data = $this->trailerCheckService->storeCheck($delivery_id, $request, 'unloading', $loading_detail_id);
            $result = new SubmitDefaultResource($data, 'Success create trailer check unloading');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function storeCheckReturn(CreateCheckLoadingRequest $request, $delivery_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerCheckService->storeCheck($delivery_id, $request, 'pulang');
            $result = new SubmitDefaultResource($data, 'Success create trailer check return');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
