<?php

namespace App\Http\Controllers\Readiness;

use App\Exports\Readiness\CCReadinessExport;
use App\Http\Controllers\AdminBaseController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Readiness\GetCCReadinesResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\CcReadiness;
use App\Services\Readiness\CCReadinessService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class CCReadinessController extends AdminBaseController
{
    private $ccReadinessService;
    public function __construct(CCReadinessService $ccReadinessService)
    {
        $this->ccReadinessService = $ccReadinessService;
    }

    public function ccIndex()
    {
        $date = Carbon::now();
        $daysInMonth = $date->daysInMonth;
        $head = ['Car Courier'];
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $head[$i] = $i;
        }

        return Inertia::render($this->source . 'readiness/cc_readiness/Index', [
            "title" => 'BSP Tracking | Readiness - CC Readiness',
            "additional" => [
                'head' => $head,
                'ccReadiness' => $this->ccReadinessService->getAllCCReadiness(),
            ]
        ]);
    }
    public function getData(Request $request)
    {
        try {
            $data = $this->ccReadinessService->getData($request);
            $result = new GetCCReadinesResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            // return $this->exceptionError($e->getMessage(), $e->getCode());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getCCOptions(Request $request)
    {
        try {
            // $shifts = Shift::where('branch_id', $request->branch_id)->get()->pluck('name', 'id');
            $ccReadines = CcReadiness::pluck('code', 'id');
            $choose = [
                'ready' => 'O',
            ];

            foreach ($ccReadines as $key => $value) {
                $choose[$key] = $value;
            }

            return $this->respond([
                'choose' => $choose,
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateDaily($trailer_id, Request $request)
    {
        try {
            $data = $this->ccReadinessService->updateDaily($trailer_id, $request);
            $result = new SubmitDefaultResource($data, 'Success Update Daily CC');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            $data = $this->ccReadinessService->getExportData($request);
            if ($request->valid_month != null) {
                $date = $request->valid_month;
                $month = Carbon::createFromFormat('Y-m-d', $date)->format('m');
                $year = Carbon::createFromFormat('Y-m-d', $date)->format('Y');
            } else {
                $month = Carbon::now()->format('m');
                $year = Carbon::now()->format('Y');
            }
            $monthName = Carbon::create()->month($month)->locale('id')->isoFormat('MMMM');
            $ccReadiness = $this->ccReadinessService->getAllCCReadiness();
            return Excel::download(new CCReadinessExport($data, $monthName, $ccReadiness, $year), 'bsp-daily-cc-readiness.xlsx');
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
