<?php

namespace App\Http\Controllers\Cars;

use App\Actions\Options\GetCarOptions;
use App\Actions\Options\GetCarTypeOptions;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Car\CreateCarColorRequest;
use App\Http\Resources\Car\CarColorListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Car\CarColorService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CarColorController extends AdminBaseController
{
    private $carColorService;
    private $getCarOption;
    private $getCarTypeOptions;
    public function __construct(
        CarColorService $carColorService,
        GetCarOptions $getCarOption,
        GetCarTypeOptions $getCarTypeOptions
    ) {
        $this->carColorService = $carColorService;
        $this->getCarOption = $getCarOption;
        $this->getCarTypeOptions = $getCarTypeOptions;
    }

    public function carColorIndex()
    {
        return Inertia::render($this->source . 'cars/carColor/index', [
            "title" => 'Car List',
            "additional" => [
                "cars" => $this->getCarOption->handle(),
            ]
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->carColorService->getData($request);
            $result = new CarColorListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateCarColorRequest $request)
    {
        try {
            $data = $this->carColorService->create($request);

            $result = new SubmitDefaultResource($data, 'Sukses Menambahkan Warna Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, CreateCarColorRequest $request)
    {
        try {
            $data = $this->carColorService->update($id, $request);

            $result = new SubmitDefaultResource($data, 'Sukses Mengupdate Warna Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->carColorService->delete($id);

            $result = new SubmitDefaultResource($data, 'Sukses Menghapus Warna Mobil');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getCarTypeOptions($id)
    {
        return $this->getCarTypeOptions->handle($id);
    }
}
