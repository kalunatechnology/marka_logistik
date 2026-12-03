<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Drivers\CreateRequest;
use App\Http\Resources\Driver\DriverListResource;
use App\Http\Resources\Driver\DriverResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Users\Driver\DriverService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DriverController extends AdminBaseController
{
    private $form_path = "drivers/Form";
    public function __construct(private DriverService $driverService)
    {
        $this->driverService = $driverService;
        $this->title = "Drivers";
        $this->path = "drivers/Index";
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->driverService->getData($request);
            $result = new DriverListResource($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    // Render create page
    public function create()
    {
        return Inertia::render($this->source . $this->form_path, [
            "title" => 'Add Driver',
        ]);
    }

    public function edit($id)
    {
        $data = $this->driverService->getById($id);
        $result = new DriverResource($data, 'Success get driver data');

        return Inertia::render($this->source . $this->form_path, [
            "title" => 'Edit Driver',
            "data" => $result
        ]);
    }

    public function createData(CreateRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $this->driverService->createData($request);
            $result = new SubmitDefaultResource($data, 'Success create driver data');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $data = $this->driverService->updateData($request, $id);
            $result = new SubmitDefaultResource($data, 'Success update driver data');
            DB::commit();

            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {

        try {
            DB::beginTransaction();

            $data = $this->driverService->deleteData($id);
            $result = new SubmitDefaultResource($data, 'Success delete driver data');
            DB::commit();

            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
