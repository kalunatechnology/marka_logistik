<?php

namespace App\Http\Controllers\Readiness;

use App\Exports\Readiness\MPReadinessExport;
use App\Http\Controllers\AdminBaseController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Readiness\GetCCReadinesResource;
use App\Http\Resources\Readiness\GetMPReadinesResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Models\MpReadiness;
use App\Services\Readiness\MPReadinessService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class MPReadinessController extends AdminBaseController
{
    private $mpReadinessService;
    public function __construct(MPReadinessService $mpReadinessService)
    {
        $this->mpReadinessService = $mpReadinessService;
    }

    public function mpIndex()
    {
        $date = Carbon::now();
        $daysInMonth = $date->daysInMonth;
        $head = ['Man Power'];
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $head[$i] = $i;
        }

        return Inertia::render($this->source . 'readiness/mp_readiness/Index', [
            "title" => 'BSP Tracking | Readiness - MP Readiness',
            "additional" => [
                'head' => $head,
                'mpReadiness' => $this->mpReadinessService->getAllMPReadiness(),
            ]
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->mpReadinessService->getData($request);
            $result = new GetMPReadinesResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getMPOptions(Request $request)
    {
        try {
            // $shifts = Shift::where('branch_id', $request->branch_id)->get()->pluck('name', 'id');
            $mpReadiness = MpReadiness::pluck('code', 'id');
            $choose = [
                'ready' => 'O',
            ];

            foreach ($mpReadiness as $key => $value) {
                $choose[$key] = $value;
            }

            return $this->respond([
                'choose' => $choose,
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateDaily($driver_id, Request $request)
    {
        try {
            $data = $this->mpReadinessService->updateDaily($driver_id, $request);
            $result = new SubmitDefaultResource($data, 'Success Update Daily MP');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            $data = $this->mpReadinessService->getExportData($request);
            if ($request->valid_month != null) {
                $date = $request->valid_month;
                $month = Carbon::createFromFormat('Y-m-d', $date)->format('m');
                $year = Carbon::createFromFormat('Y-m-d', $date)->format('Y');
            } else {
                $month = Carbon::now()->format('m');
                $year = Carbon::now()->format('Y');
            }
            $monthName = Carbon::create()->month($month)->locale('id')->isoFormat('MMMM');
            $mpReadiness = $this->mpReadinessService->getAllMPReadiness();
            return Excel::download(new MPReadinessExport($data, $monthName, $mpReadiness, $year), 'bsp-daily-mp-readiness.xlsx');
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
