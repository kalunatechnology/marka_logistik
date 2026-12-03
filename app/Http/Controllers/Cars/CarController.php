<?php

namespace App\Http\Controllers\Cars;

use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Car\CreateCarRequest;
use App\Http\Resources\Car\CarListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Car\CarService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CarController extends AdminBaseController
{
    private $carService;
    public function __construct(
        CarService $carService,
    ) {
        $this->carService = $carService;
    }

    public function carIndex()
    {
        return Inertia::render($this->source . 'cars/car/index', [
            "title" => 'Car List',

        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->carService->getData($request);
            $result = new CarListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateCarRequest $request)
    {
        try {
            $data = $this->carService->create($request);

            $result = new SubmitDefaultResource($data, 'Sukses Menambahkan Jenis Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, CreateCarRequest $request)
    {
        try {
            $data = $this->carService->update($id, $request);

            $result = new SubmitDefaultResource($data, 'Sukses Mengupdate Jenis Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->carService->delete($id);

            $result = new SubmitDefaultResource($data, 'Sukses Menghapus Jenis Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
