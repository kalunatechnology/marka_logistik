<?php

namespace App\Http\Controllers\Api\V1\Trailers;

use App\Http\Controllers\ApiBaseController;
use App\Http\Resources\Api\V1\Trailers\TrailerListResource as APITrailerListResource;
use App\Services\Api\V1\Trailers\TrailerService;
use Illuminate\Http\Request;

class TrailerController extends ApiBaseController
{
    private $trailerService;
    public function __construct(TrailerService $trailerService)
    {
        $this->trailerService = $trailerService;
    }

    public function index(Request $request)
    {
        try {
            $data = $this->trailerService->getData($request);
            $result = new APITrailerListResource($data, 'Success Get Trailers');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
