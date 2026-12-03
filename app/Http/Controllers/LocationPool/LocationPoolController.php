<?php

namespace App\Http\Controllers\LocationPool;

use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\LocationPool\CreateRequest;
use App\Http\Resources\LocationPool\LocationPoolListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\LocationPool\LocationService;
use Illuminate\Http\Request;

class LocationPoolController extends AdminBaseController
{
    private $locationService;
    public function __construct(LocationService $locationService)
    {
        $this->locationService = $locationService;
        $this->path = 'location_pool/Index';
        $this->title = 'Data Lokasi Pool';
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->locationService->getData($request);
            $result = new LocationPoolListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateRequest $request)
    {
        try {
            $data = $this->locationService->createData($request);
            $result = new SubmitDefaultResource($data, "Data berhasil ditambahkan");
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData(CreateRequest $request, $id)
    {
        try {
            $data = $this->locationService->updateData($request, $id);
            $result = new SubmitDefaultResource($data, "Data berhasil diubah");
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->locationService->deleteData($id);
            $result = new SubmitDefaultResource($data, "Data berhasil dihapus");
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
