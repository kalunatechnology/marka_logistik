<?php

namespace App\Http\Controllers\Deliveries\Actived\SopChecks;

use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\SopCheck\CreateRequest;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\Deliveries\Loading\LoadingDetailListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\LoadingDetail;
use App\Services\Deliveries\Actived\ActivedService;
use App\Services\Deliveries\Actived\Loading\LoadingService;
use App\Services\Deliveries\Actived\SopChecks\SopCheckService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CheckSopController extends AdminBaseController
{
    private $activedService;
    private $getDeliveryDetailMenu;
    private $sopCheckService;
    private $loadingService;
    public function __construct(
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        ActivedService $activedService,
        SopCheckService $sopCheckService,
        LoadingService $loadingService,
    ) {
        $this->activedService = $activedService;
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->sopCheckService = $sopCheckService;
        $this->loadingService = $loadingService;
    }

    public function loadingIndex($delivery_id)
    {
        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);

        $sopQuestionDriver = $this->sopCheckService->generateQuestionParam('driver');
        $sopQuestionAssistant = $this->sopCheckService->generateQuestionParam('assistant');

        $detailSop = $this->sopCheckService->getDetail($delivery->id);

        return Inertia::render($this->source . "deliveries/actived/sop-checks/Loading", [
            "title" => "Check SOP (Loading)",
            'isEdit' => $this->sopCheckService->isEdit($delivery_id),
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource,
                'sopQuestionDriver' => $sopQuestionDriver,
                'sopQuestionAssistant' => $sopQuestionAssistant,
                'data' => $detailSop,
            ]
        ]);
    }

    public function loadingStore(CreateRequest $request, $delivery_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->sopCheckService->loadingStore($request, $delivery_id);
            $result = new SubmitDefaultResource($data, "Success create SOP Check");

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function loadingUpdate(CreateRequest $request, $delivery_id, $delivery_check_sop_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->sopCheckService->update($request, $delivery_id, $delivery_check_sop_id);
            $result = new SubmitDefaultResource($data, "Success update SOP Check");

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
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

    public function unloadingIndex($delivery_id)
    {
        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);

        return Inertia::render($this->source . "deliveries/actived/sop-checks/IndexUnloading", [
            "title" => "Check SOP (Unload)",
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource,
            ]
        ]);
    }

    public function unloadingCreate($delivery_id, $loading_detail_id)
    {
        $delivery = $this->activedService->getById($delivery_id);
        $deliveryResource = new DeliveryResource($delivery);

        $loadingDetail = LoadingDetail::with('destinationUnloading')->find($loading_detail_id);
        if (!$loadingDetail) {
            return back()->with('error', 'Loading detail not found');
        }

        $sopQuestionDriver = $this->sopCheckService->generateQuestionParam('driver');
        $sopQuestionAssistant = $this->sopCheckService->generateQuestionParam('assistant');

        $detailSop = $this->sopCheckService->getDetailUnload($delivery, $loadingDetail);

        return Inertia::render($this->source . "deliveries/actived/sop-checks/Unloading", [
            "title" => "Check SOP (Unloading)",
            'isEdit' => $this->sopCheckService->isEditUnload($delivery, $loadingDetail),
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($delivery_id),
                'id' => $delivery_id,
                'delivery' => $deliveryResource,
                'sopQuestionDriver' => $sopQuestionDriver,
                'sopQuestionAssistant' => $sopQuestionAssistant,
                'loading_detail' => $loadingDetail,
                'data' => $detailSop,
            ]
        ]);
    }

    public function unloadingStore(CreateRequest $request, $delivery_id, $loading_detail_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->sopCheckService->unloadingStore($request, $delivery_id, $loading_detail_id);
            $result = new SubmitDefaultResource($data, "Success create SOP Check");

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function unloadingUpdate(CreateRequest $request, $delivery_id, $loading_detail_id, $delivery_check_sop_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->sopCheckService->update($request, $delivery_id, $delivery_check_sop_id);
            $result = new SubmitDefaultResource($data, "Success update SOP Check");

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
