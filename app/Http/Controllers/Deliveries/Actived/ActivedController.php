<?php

namespace App\Http\Controllers\Deliveries\Actived;

use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Deliveries\DeliveryListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Http\Resources\Deliveries\DeliveryResource;
use App\Services\Deliveries\Actived\ActivedService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ActivedController extends AdminBaseController
{
    private $activeService;
    public function __construct(ActivedService $activeService)
    {
        $this->activeService = $activeService;
    }
    public function activedIndex()
    {
        try {
            return Inertia::render($this->source . 'deliveries/actived/Index', [
                "title" => "Pengiriman | Pengiriman yang aktif",
            ]);
        } catch (\Exception $e) {
            Log::error('Error in assignedIndex: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->activeService->getData($request);
            $result = new DeliveryListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getDataById($id)
    {
        try {
            $data = $this->activeService->getById($id);
            $result = new DeliveryResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getDataById: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            DB::beginTransaction();
            $data = $this->activeService->deleteData($id);

            $result = new SubmitDefaultResource($data, 'Success delete delivery data');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
