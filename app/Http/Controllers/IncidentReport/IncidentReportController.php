<?php

namespace App\Http\Controllers\IncidentReport;

use App\Exports\IncidentReport\IncidentReportExport;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\IncidentReport\ResolveRequest;
use App\Http\Resources\IncidentReport\IncidentReportResource;
use App\Services\IncidentReport\IncidentReportService;
use App\Http\Resources\Api\V1\Incident\IncidentReportResource as APIIncidentReportResource;
use App\Http\Resources\SubmitDefaultResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class IncidentReportController extends AdminBaseController
{
    private $incidentReportService;
    public function __construct(IncidentReportService $incidentReportService)
    {
        $this->incidentReportService = $incidentReportService;
    }

    public function incidentIndex()
    {
        return Inertia::render($this->source . 'incident_reports/index', [
            "title" => "Pelaporan Driver",
        ]);
    }

    public function incidentDetail($id)
    {
        $data = $this->incidentReportService->getDataById($id);
        return Inertia::render($this->source . 'incident_reports/detail', [
            "title" => "Detail Pelaporan Driver",
            "id" => $id,
            "data" => new APIIncidentReportResource($data, "Success Get Data"),
        ]);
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

    public function resolved(ResolveRequest $request, $id)
    {
        try {
            $data = $this->incidentReportService->resolve($id, $request);
            $result = new APIIncidentReportResource($data, "Success Resolved Report");
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error in getData: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            $start_date = $request->start_date ?? "";
            $end_date = $request->end_date ?? "";
            $data = $this->incidentReportService->getData($request);
            $result = new IncidentReportResource($data);
            return Excel::download(new IncidentReportExport($result, $start_date, $end_date), 'incident_report.xlsx');
        } catch (\Exception $e) {
            Log::error('Error in exportExcel: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $data = $this->incidentReportService->delete($id);
            $result = new SubmitDefaultResource($data, "Data berhasil dihapus");
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
