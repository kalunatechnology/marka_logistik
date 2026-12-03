<?php

namespace App\Http\Controllers\Data;

use App\Actions\Options\GetDriverOptions;
use App\Exports\Data\SOPDataExport;
use App\Http\Controllers\AdminBaseController;
use App\Services\Data\SopCheckDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class SopCheckDataController extends AdminBaseController
{
    protected $sopCheckDataService;
    protected $getDriverOptions;
    public function __construct(SopCheckDataService $sopCheckDataService, GetDriverOptions $getDriverOptions)
    {
        $this->sopCheckDataService = $sopCheckDataService;
        $this->getDriverOptions = $getDriverOptions;
        $this->path = 'data/sop-check-data/Index';
        $this->title = 'Data | List Pengecekan SOP';
        $this->data = [
            'listDriver' => $this->getDriverOptions->allDriver(),
        ];
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->sopCheckDataService->getData($request);
            return $this->respond(
                $data
            );
        } catch (\Exception $e) {
            Log::error('Error : ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }
    public function exportExcel(Request $request)
    {
        try {
            $data = $this->sopCheckDataService->getDataExportV2Chunked($request);

            return Excel::download(new SOPDataExport($data), "sop.xlsx");
        } catch (\Exception $e) {
            Log::error('Error in exportExcel: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
