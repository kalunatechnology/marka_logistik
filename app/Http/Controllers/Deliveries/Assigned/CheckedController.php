<?php

namespace App\Http\Controllers\Deliveries\Assigned;

use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Deliveries\Assigned\CheckDriver\ApdCheckRequest;
use App\Http\Requests\Deliveries\Assigned\CheckDriver\HealthCheckRequest;
use App\Http\Resources\Deliveries\Checked\SubmitCheckedApdDriverResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Deliveries\Assigned\CheckedService;

class CheckedController extends AdminBaseController
{
    private $checkedService;
    public function __construct(CheckedService $checkedService)
    {
        $this->checkedService = $checkedService;
    }

    public function getData($delivery_id)
    {
        try {
            $data =  $this->checkedService->getHealthCheck($delivery_id);
            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createHealthData($id, HealthCheckRequest $request)
    {
        try {
            $data =  $this->checkedService->createHealthCheck($request, $id);
            $result = new SubmitDefaultResource($data, 'Success create health check');

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateHealthData($id, $delivery_driver_check_id, HealthCheckRequest $request)
    {
        try {
            $data =  $this->checkedService->updateHealthCheck($request, $id, $delivery_driver_check_id);
            $result = new SubmitDefaultResource($data, 'Success update health check');

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function checkApdData($id, $delivery_driver_check_id, ApdCheckRequest $request){
        try {
            $data =  $this->checkedService->apdCheck($request, $id, $delivery_driver_check_id);
            $result = new SubmitCheckedApdDriverResource($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deliveryOtw($id){
        try {
            $data =  $this->checkedService->otw($id);
            $result = new SubmitDefaultResource($data, 'Delivery already on the way');

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
