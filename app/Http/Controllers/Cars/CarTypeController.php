<?php

namespace App\Http\Controllers\Cars;

use App\Actions\Options\GetCarOptions;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Car\CreateCarTypeRequest;
use App\Http\Resources\Car\CarTypeListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Car\CarTypeService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CarTypeController extends AdminBaseController
{
    private $carTypeService;
    private $getCarsOption;
    public function __construct(
        CarTypeService $carTypeService,
        GetCarOptions $getCarsOption
    ) {
        $this->carTypeService = $carTypeService;
        $this->getCarsOption = $getCarsOption;
    }

    public function carTypeIndex()
    {
        return Inertia::render($this->source . 'cars/carType/index', [
            "title" => 'Car List',
            "additional" => [
                "cars" => $this->getCarsOption->handle(),
            ]
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->carTypeService->getData($request);
            $result = new CarTypeListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateCarTypeRequest $request)
    {
        try {
            $data = $this->carTypeService->create($request);

            $result = new SubmitDefaultResource($data, 'Sukses Menambahkan Type Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, CreateCarTypeRequest $request)
    {
        try {
            $data = $this->carTypeService->update($id, $request);

            $result = new SubmitDefaultResource($data, 'Sukses Mengupdate Type Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->carTypeService->delete($id);

            $result = new SubmitDefaultResource($data, 'Sukses Menghapus Type Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
