<?php

namespace App\Http\Controllers\Api\V1\CarUnitCheck;

use App\Http\Controllers\ApiBaseController;
use App\Http\Requests\Api\V1\CarUnitChecks\CreateCarUnitCheckRequest;
use App\Services\Api\V1\CarUnitCheck\CarUnitCheckService;
use Illuminate\Support\Facades\DB;

class CarUnitCheckController extends ApiBaseController
{
    private $carUnitCheckService;
    public function __construct(CarUnitCheckService $carUnitCheckService)
    {
        $this->carUnitCheckService = $carUnitCheckService;
    }

    public function getQuestionCheck($delivery_id)
    {
        try {
            $data = $this->carUnitCheckService->getQuestionCheck($delivery_id);
            return $this->respond([
                "meta" => [
                    "success" => true,
                    "message" => "Success get question check"
                ],
                "data" => $data
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateCarUnitCheckRequest $request, $delivery_id)
    {
        try {
            DB::beginTransaction();
            $this->carUnitCheckService->create($delivery_id,$request);

            DB::commit();
            return $this->messageSuccess("Success create data car unit check");
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
