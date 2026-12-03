<?php

namespace App\Http\Controllers\Api\V1\SOS;

use App\Http\Controllers\ApiBaseController;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Api\V1\SOS\SOSService;
use Illuminate\Http\Request;

class SOSController extends ApiBaseController
{
    protected $sosService;
    public function __construct(SOSService $sosService)
    {
        $this->sosService = $sosService;
    }

    public function create(Request $request)
    {
        try {
            $data = $this->sosService->createSOS($request);
            $result = new SubmitDefaultResource($data, 'SOS created successfully');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
