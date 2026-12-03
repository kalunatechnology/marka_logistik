<?php

namespace App\Http\Controllers\Data;

use App\Actions\Options\GetDriverOptions;
use App\Actions\Options\GetLocationPoolOptions;
use App\Actions\Options\GetTrailerOptions;
use App\Exports\Data\DeliveryDriverCheckExport;
use App\Http\Controllers\AdminBaseController;
use App\Http\Resources\Data\DeliveryCheckDriverExportResource;
use App\Http\Resources\Deliveries\Checked\CheckDriverListResource;
use App\Services\Data\DeliveryDriverCheckService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class DeliveryDriverCheckController extends AdminBaseController
{

    private $deliveryDriverCheckService;
    private $getDriverOptions;
    private $getTrailerOptions;
    private $getLocationPoolOptions;
    public function __construct(DeliveryDriverCheckService $deliveryDriverCheckService, GetDriverOptions $getDriverOptions, GetTrailerOptions $getTrailerOptions, GetLocationPoolOptions $getLocationPoolOptions,)
    {
        $this->deliveryDriverCheckService = $deliveryDriverCheckService;
        $this->getDriverOptions = $getDriverOptions;
        $this->getTrailerOptions = $getTrailerOptions;
        $this->getLocationPoolOptions = $getLocationPoolOptions;
        $this->path = 'data/delivery-driver-check/Index';
        $this->title = 'Data | List Pengecekan Driver dan APD';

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
            $data = $this->deliveryDriverCheckService->getData($request);
            $result = new CheckDriverListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            Log::error('Error : ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            $start_created_at = $request->start_created_at;
            $end_created_at = $request->end_created_at;

            $start_delivery_date = $request->start_delivery_date;
            $end_delivery_date = $request->end_delivery_date;

            $filter_status_health = $request->filter_status_health == "good" ? 1 : 0;
            $filter_status_apd = $request->filter_status_apd == "good" ? 1 : 0;
            $filter_is_assistant = $request->filter_is_assistant == "driver" ? 0 : 1;

            $filter = [
                "start_created_at" => $start_created_at,
                "end_created_at" => $end_created_at,
                "start_delivery_date" => $start_delivery_date,
                "end_delivery_date" => $end_delivery_date,
                "filter_status_health" => $filter_status_health,
                "filter_status_apd" => $filter_status_apd,
                "filter_is_assistant" => $filter_is_assistant,
            ];

            $now = Carbon::now();
            $now = $now->format('d F Y');

            $data = $this->deliveryDriverCheckService->getExportDataV2($request);
            $result = new DeliveryCheckDriverExportResource($data);

            return Excel::download(new DeliveryDriverCheckExport($result, $filter), "data_apd_kesehatan.xlsx");
        } catch (\Exception $e) {
            Log::error('Error in exportExcel: ' . $e->getMessage());
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    // public function export(Request $request)
    // {
    //     try {
    //         // $start_created_at = $request->start_created_at;
    //         // $end_created_at = $request->end_created_at;

    //         // $start_delivery_date = $request->start_delivery_date;
    //         // $end_delivery_date = $request->end_delivery_date;

    //         // $filter_status_health = $request->filter_status_health == "good" ? 1 : 0;
    //         // $filter_status_apd = $request->filter_status_apd == "good" ? 1 : 0;
    //         // $filter_is_assistant = $request->filter_is_assistant == "driver" ? 0 : 1;

    //         // $filter = [
    //         //     "start_created_at" => $start_created_at,
    //         //     "end_created_at" => $end_created_at,
    //         //     "start_delivery_date" => $start_delivery_date,
    //         //     "end_delivery_date" => $end_delivery_date,
    //         //     "filter_status_health" => $filter_status_health,
    //         //     "filter_status_apd" => $filter_status_apd,
    //         //     "filter_is_assistant" => $filter_is_assistant,
    //         // ];

    //         // $now = Carbon::now();
    //         // $now = $now->format('d F Y');

    //         // $data = $this->deliveryDriverCheckService->getExportData($request);
    //         // $result = new DeliveryCheckDriverExportResource($data);

    //         return Excel::download(new DeliveryDriverCheckExport(), 'data_apd_kesehatan.xlsx');
    //     } catch (\Exception $e) {
    //         Log::error('Error in exportExcel: ' . $e->getMessage());
    //         return $this->exceptionError($e, $e->getMessage());
    //     }
    // }
}
