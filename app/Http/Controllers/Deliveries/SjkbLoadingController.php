<?php

namespace App\Http\Controllers\Deliveries;

use App\Actions\Options\GetDriverOptions;
use App\Actions\Options\GetLocationPoolOptions;
use App\Actions\Options\GetTrailerOptions;
use App\Exports\Delivery\SJKBExport;
use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Deliveries\SjkbLoading\SjkbLoadingListResource;
use App\Services\Deliveries\SjkbLoadingService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class SjkbLoadingController extends AdminBaseController
{
    protected $sjkbLoadingService;
    protected $getDriverOptions;
    protected $getTrailerOptions;
    protected $getLocationPoolOptions;
    public function __construct(SjkbLoadingService $sjkbLoadingService, GetDriverOptions $getDriverOptions, GetTrailerOptions $getTrailerOptions, GetLocationPoolOptions $getLocationPoolOptions,)
    {
        $this->sjkbLoadingService = $sjkbLoadingService;
        $this->getDriverOptions = $getDriverOptions;
        $this->getTrailerOptions = $getTrailerOptions;
        $this->getLocationPoolOptions = $getLocationPoolOptions;
        $this->title = 'SJKB & Loading';
        $this->path = 'deliveries/sjkb-loading/Index';

        $this->data = [
            'listDriver' => $this->getDriverOptions->allDriver(),
            'listTrailer' => $this->getTrailerOptions->allTrailer(),
            "loading_location_list" => $this->getLocationPoolOptions->handle(['loading']),
            "unloading_location_list" =>
            $this->getLocationPoolOptions->handle(['unloading']),
        ];
    }

    public function getData(Request $request)
    {
        try {
            // $data = LoadingDetail::with('loading', 'loading.delivery', 'unloading')->paginate(10);
            // $result = new SjkbLoadingListResource($data);
            // return $this->respond($result);
            $data = $this->sjkbLoadingService->getData($request);
            $result = new SjkbLoadingListResource($data);
            // return $request->all();
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            $data = $this->sjkbLoadingService->getData($request, 'export');
            $result = new SjkbLoadingListResource($data);
            return Excel::download(new SJKBExport($result), 'sjkb-loading.xlsx');
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
