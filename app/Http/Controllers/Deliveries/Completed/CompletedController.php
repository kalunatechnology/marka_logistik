<?php

namespace App\Http\Controllers\Deliveries\Completed;

use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Deliveries\DeliveryListResource;
use App\Services\Deliveries\DeliveryService;
use Illuminate\Http\Request;

class CompletedController extends AdminBaseController
{
    private $deliveryService;
    public function __construct(DeliveryService $deliveryService)
    {
        $this->deliveryService = $deliveryService;

        $this->title = "Completed Deliveries";
        $this->path = "deliveries/completed/Index";
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->deliveryService->getData($request, 'completed');
            $result = new DeliveryListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
