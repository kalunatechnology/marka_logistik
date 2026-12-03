<?php

namespace App\Http\Controllers\Deliveries\Actived\OnroadCalling;

use App\Actions\Options\GetOnroadOptions;
use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Delivery\OnroadCalling\CreateDeliveryOnroadRequest;
use App\Http\Requests\Delivery\OnroadCalling\UpdateDeliveryOnroadRequest;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Http\Resources\Deliveries\OnroadCalling\ListOnroadResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Deliveries\Actived\ActivedService;
use App\Services\Deliveries\OnroadCalling\OnroadCallingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OnroadCallingController extends AdminBaseController
{
    private $getDeliveryDetailMenu;
    private $onroadCallingService;
    private $activedService;
    private $getOnroadOptions;
    public function __construct(
        GetDeliveryDetailMenuAction $getDeliveryDetailMenu,
        ActivedService $activedService,
        GetOnroadOptions $getOnroadOptions,
        OnroadCallingService $onroadCallingService
    ) {
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->activedService = $activedService;
        $this->getOnroadOptions = $getOnroadOptions;
        $this->onroadCallingService = $onroadCallingService;
    }

    public function onroadIndex($id)
    {
        $delivery = $this->activedService->getById($id);
        $onroad_menu = $this->getOnroadOptions->handle();
        $deliveryResource = new DeliveryResource($delivery);
        return Inertia::render($this->source . 'deliveries/actived/onroad_calling/Index', [
            "title" => 'Data Onroad Monitoring',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'id' => $id,
                'delivery' => $deliveryResource,
                'onroad_menu' => $onroad_menu
            ]
        ]);
    }

    public function getData(Request $request, $id)
    {
        try {
            $data = $this->onroadCallingService->getData($id, $request);
            $result = new ListOnroadResource($data);
            return $result;
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateDeliveryOnroadRequest $request, $id)
    {
        try {
            $data = $this->onroadCallingService->create($id, $request);
            $result = new SubmitDefaultResource($data, "Data berhasil ditambahkan");
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData(UpdateDeliveryOnroadRequest $request, $id)
    {
        try {
            $data = $this->onroadCallingService->update($id, $request);
            $result = new SubmitDefaultResource($data, "Data berhasil diperbarui");
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->onroadCallingService->delete($id);
            $result = new SubmitDefaultResource($data, "Data berhasil dihapus");
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
