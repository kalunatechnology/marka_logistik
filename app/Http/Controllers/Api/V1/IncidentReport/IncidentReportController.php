<?php

namespace App\Http\Controllers\Api\V1\IncidentReport;

use App\Http\Controllers\ApiBaseController;
use App\Http\Requests\Api\IncidentReport\CreateReportRequest;
use App\Http\Resources\Api\V1\Incident\IncidentReportListResource;
use App\Http\Resources\IncidentReport\IncidentReportResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\IncidentReport\IncidentReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class IncidentReportController extends ApiBaseController
{
    private $incidentReportService;
    public function __construct(IncidentReportService $incidentReportService)
    {
        $this->incidentReportService = $incidentReportService;
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->incidentReportService->getData($request);
            $result = new IncidentReportResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getDataByUserId(Request $request)
    {
        try {
            $data = $this->incidentReportService->getDataByUserId($request);
            $result = new IncidentReportListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }


    public function getDataById(Request $request, $id)
    {
        try {
            $data = $this->incidentReportService->getDataById( $id);
            $result = new IncidentReportListResource($data, "Success Get Data");
            return $this->respond($result);
            return $data;
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }


    public function create(CreateReportRequest $request)
    {
        try {
            $data = $this->incidentReportService->create($request);
            $result = new SubmitDefaultResource($data, 'Success Menambahkan Laporan');
            return $this->respond($result);
            return $request->all();
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function update(CreateReportRequest $request, $id)
    {
        try {
            $data = $this->incidentReportService->update($request, $id);
            $result = new SubmitDefaultResource($data, 'Success Update Laporan');
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $data = $this->incidentReportService->delete($id);
            $result = new SubmitDefaultResource($data, 'Success Delete Laporan');
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
