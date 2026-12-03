<?php

namespace App\Http\Controllers\Data;

use App\Actions\Options\GetDriverOptions;
use App\Exports\Data\WACExport;
use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Data\WACTrailerCheckResource;
use App\Services\Data\WACTrailerCheckService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class WACTrailerCheckController extends AdminBaseController
{
    protected $wacService;
    protected $getDriverOptions;

    public function __construct(WACTrailerCheckService $wacService, GetDriverOptions $getDriverOptions)
    {
        $this->wacService = $wacService;
        $this->getDriverOptions = $getDriverOptions;
        $this->path = 'data/wac-trailer-check/Index';
        $this->title = 'Data | List Pengecekan Driver dan APD';
        $this->data = [
            'listDriver' => $this->getDriverOptions->allDriver(),
        ];
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->wacService->getData($request);
            // $data = $data['data'];
            // $kepulangan = $data['kepulanganTrailerCheck'];
            $result = new WACTrailerCheckResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error : ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            $data = $this->wacService->getData($request);
            $result = new WACTrailerCheckResource($data);

            return Excel::download(new WACExport($result), "wac.xlsx");
        } catch (\Exception $e) {
            Log::error('Error in exportExcel: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
