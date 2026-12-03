<?php

namespace App\Http\Controllers\Api\V1\TrailerChecks;

use App\Http\Controllers\ApiBaseController;
use App\Http\Requests\Api\TrailerChecks\FinishTrailerCheckRequest;
use App\Http\Requests\Api\V1\TrailerChecks\CreateTrailerCheckRequest;
use App\Http\Resources\Api\V1\TrailerChecks\GetQuestionCheckListResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Api\V1\TrailerChecks\TrailerCheckService;
use Illuminate\Support\Facades\DB;

class TrailerCheckController extends ApiBaseController
{
    private $trailerCheckService;
    public function __construct(TrailerCheckService $trailerCheckService)
    {
        $this->trailerCheckService = $trailerCheckService;
    }

    public function getQuestionCheck()
    {
        try {
            $data = $this->trailerCheckService->getQuestionData();

            $result = new GetQuestionCheckListResource($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function checked(CreateTrailerCheckRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerCheckService->createData($request);
            $result = new SubmitDefaultResource($data, 'Trailer check has been submitted');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function finishChecked(FinishTrailerCheckRequest $request, $delivery_id, $pool_id)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerCheckService->finishChecked($request, $delivery_id, $pool_id);
            $result = new SubmitDefaultResource($data, 'Trailer check has been finished');



            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
