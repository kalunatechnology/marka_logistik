<?php

namespace App\Http\Controllers\Deliveries;

use App\Actions\Options\GetLocationPoolOptions;
use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Models\Delivery;
use App\Services\Deliveries\Actived\ActivedService;
use Inertia\Inertia;

class DetailDeliveryManagementController extends AdminBaseController
{

    private $getDeliveryDetailMenu;
    private $activedService;
    private $getLocationPoolOptions;

    public function __construct(GetDeliveryDetailMenuAction $getDeliveryDetailMenu, ActivedService $activedService, GetLocationPoolOptions $getLocationPoolOptions)
    {
        $this->getDeliveryDetailMenu = $getDeliveryDetailMenu;
        $this->activedService = $activedService;
        $this->getLocationPoolOptions = $getLocationPoolOptions;
    }

    public function detail($id)
    {
        $delivery = Delivery::with(['logDriverCheck.driverCheck', 'logDriverCheck.assistantDriverCheck'])->find($id);
        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery not found');
        }
        $deliveryResource = new DeliveryResource($delivery);
        $loadingLocation = $this->getLocationPoolOptions->handle(['loading']);
        $unloadingLocation = $this->getLocationPoolOptions->handle(['unloading']);
        return Inertia::render($this->source . 'deliveries/Detail', [
            "title" => 'Detail Pengiriman',
            "additional" => [
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'id' => $id,
                'delivery' => $deliveryResource,
                "loading_location_list" => $loadingLocation,
                "unloading_location_list" => $unloadingLocation,
            ]
        ]);
    }

    public function checkDriverAssistant($id)
    {
        $delivery = $this->activedService->getById($id);
        $deliveryResource = new DeliveryResource($delivery);
        return Inertia::render($this->source . 'deliveries/assigned/checked-driver-assistant/Index', [
            "title" => 'Cek Driver & Asisten',
            "additional" => [
                'id' => $id,
                'menu' => $this->getDeliveryDetailMenu->handle($id),
                'delivery' => $deliveryResource
            ]
        ]);
    }
}
