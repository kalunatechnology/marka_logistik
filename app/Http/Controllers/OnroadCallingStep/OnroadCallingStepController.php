<?php

namespace App\Http\Controllers\OnroadCallingStep;

use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\OnroadCallingStep\OnroadRequest;
use App\Http\Resources\OnroadCallingStep\OnroadListResource;
use App\Http\Resources\Settings\User\SubmitUserResource;
use App\Services\OnroadCalling\OnroadCallingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OnroadCallingStepController extends AdminBaseController
{
    private $onroadCallingStepService;
    public function __construct(OnroadCallingService $onroadCallingStepService)
    {
        $this->onroadCallingStepService = $onroadCallingStepService;
    }

    public function onroadIndex()
    {

        return Inertia::render($this->source . 'onroad_calling_steps/index', [
            "title" => 'Admin | Data Lokasi Check Point',
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->onroadCallingStepService->getData($request);
            $result = new OnroadListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(OnroadRequest $request)
    {
        try {
            $data = $this->onroadCallingStepService->create($request);
            $result = new SubmitUserResource($data, 'Success Create Data Penelponan');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, OnroadRequest $request)
    {
        try {
            $data = $this->onroadCallingStepService->update($id, $request);
            $result = new SubmitUserResource($data, 'Success Update Data Penelponan');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->onroadCallingStepService->delete($id);

            $result = new SubmitUserResource($data, 'Success Delete Data Penelponan');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
