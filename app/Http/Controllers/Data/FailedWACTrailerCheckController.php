<?php

namespace App\Http\Controllers\Data;

use App\Actions\Options\GetDriverOptions;
use App\Exports\Data\FailedWACExport;
use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Data\FailedWACTrailerCheckResource;
use App\Services\Data\WACTrailerCheckService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class FailedWACTrailerCheckController extends AdminBaseController
{
    protected $wacService;

    protected $getDriverOptions;

    public function __construct(WACTrailerCheckService $wacService, GetDriverOptions $getDriverOptions)
    {
        $this->wacService = $wacService;
        $this->getDriverOptions = $getDriverOptions;
        $this->path = 'data/failed-wac-trailer-check/IndexV2';
        $this->title = 'Data | List Pengecekan Driver dan APD Gagal';
        $this->data = [
            'listDriver' => $this->getDriverOptions->allDriver(),
        ];
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->wacService->getData($request);
            $result = new FailedWACTrailerCheckResource($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error : ' . $e->getMessage());

            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            // Gunakan method getDataForExport yang sudah difilter untuk delivery dengan pengecekan gagal
            $deliveries = $this->wacService->getDataForExport($request);

            return Excel::download(new FailedWACExport($deliveries), 'failed_wac_trailer_check.xlsx');
        } catch (\Exception $e) {
            Log::error('Error in exportExcel: ' . $e->getMessage());

            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
