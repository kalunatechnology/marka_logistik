<?php

namespace App\Http\Controllers;

use App\Http\Resources\Deliveries\Dashboard\DeliveryListResource as DashboardDeliveryListResource;
use App\Http\Resources\Deliveries\DeliveryListResource;
use App\Models\Delivery;
use App\Models\DeliveryTrailerCheck;
use App\Models\Driver;
use App\Models\IncidentReport;
use App\Models\Trailer;
use App\Services\Deliveries\DeliveryService;
use App\Services\IncidentReport\IncidentReportService;
use App\Services\Trailers\TrailerServices;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends AdminBaseController
{
    protected $deliveryService;
    protected $incidentReportService;
    protected $trailerService;
    public function __construct(DeliveryService $deliveryService, IncidentReportService $incidentReportService, TrailerServices $trailersService)
    {
        $this->deliveryService = $deliveryService;
        $this->incidentReportService = $incidentReportService;
        $this->trailerService = $trailersService;
        $this->title = "Dashboard";
        $this->path = "dashboard/index";
        Carbon::setLocale('id');

        $month = Carbon::now()->translatedFormat('F');
        $this->data = [
            'month' => $month,
        ];
    }

    public function index(Request $request): \Inertia\Response
    {
        $experience = \App\Services\Company\CompanyExperienceResolver::resolveForCurrentContext();

        if (!empty($experience['uses_legacy_car_carrier_ui'])) {
            return parent::index($request);
        }

        $blueprintCode = $experience['blueprint_code'] ?? 'APP_3PL_UNIVERSAL';

        $orders = \App\Models\Movement\MovementOrder::with(['profile', 'items', 'telemetryLogs', 'custodyLogs', 'exceptions'])
            ->latest('id')
            ->limit(10)
            ->get();

        $baseMetrics = [
            'active_orders' => \App\Models\Movement\MovementOrder::whereNotIn('lifecycle_status', ['COMPLETED', 'CANCELLED'])->count(),
            'completed_orders' => \App\Models\Movement\MovementOrder::where('lifecycle_status', 'COMPLETED')->count(),
            'open_exceptions' => \App\Models\Movement\MovementException::where('status', 'OPEN')->count(),
            'discrepancy_count' => \App\Models\Movement\MovementOrder::where('resolution_status', 'DISCREPANCY')->count(),
            'outbox_events' => \App\Models\Movement\MovementOutboxEvent::count(),
        ];

        $blueprintMetrics = match ($blueprintCode) {
            'APP_COLD_CHAIN_FOOD' => app(\App\Services\Movement\ColdChainKpiService::class)->calculateForActiveCompany(),
            'APP_WAREHOUSE_DIST' => app(\App\Services\Movement\WarehouseKpiService::class)->calculateForActiveCompany(),
            'APP_CORPORATE_ASSET' => app(\App\Services\Movement\CorporateAssetKpiService::class)->calculateForActiveCompany(),
            default => app(\App\Services\Movement\ThreePlKpiService::class)->calculateForActiveCompany(),
        };

        return Inertia::render($this->source . 'dashboards/BlueprintDashboard', [
            'title' => config('app.name') . ' | ' . ($experience['blueprint_name'] ?? 'Dashboard'),
            'additional' => [
                'experience' => $experience,
                'metrics' => array_merge($baseMetrics, $blueprintMetrics),
                'recent_orders' => $orders,
                'recent_exceptions' => \App\Models\Movement\MovementException::with('order')->where('status', 'OPEN')->latest('id')->limit(5)->get(),
                'recent_telemetry' => $blueprintCode === 'APP_COLD_CHAIN_FOOD'
                    ? \App\Models\Movement\MovementTelemetryLog::with('order')->latest('recorded_at')->limit(6)->get()
                    : [],
            ],
        ]);
    }

    public function getTotalData(Request $request)
    {
        try {
            $countAssigned = $this->deliveryService->getCountByStatus($request, 'assigned');
            $completed = $this->deliveryService->getCountByStatus($request, 'completed');
            $countOnTheWay = $this->deliveryService->getCountByStatus($request, 'on_the_way',);

            $rpsId = $this->deliveryService->getPoolId('Relay Point Semarang (RPS)');
            $ngoroId = $this->deliveryService->getPoolId('NVDC Ngoro Mojokerto');
            $ctmId = $this->deliveryService->getPoolId('Custom Multi Unloading');

            $rpsCount = $this->deliveryService->getCountByPoolId($rpsId, $request);
            $ngoroCount = $this->deliveryService->getCountByPoolId($ngoroId, $request);
            $ctmCount = $this->deliveryService->getCountByPoolId($ctmId, $request);


            $deliveries = $this->deliveryService->getNewDeliveryDashboard();
            $general_checkups = $this->trailerService->getGeneralCheckup();



            return response()->json([
                'data' => [
                    'assigned' => $countAssigned,
                    'completed' => $completed,
                    'on_the_way' => $countOnTheWay,
                    'deliveries' => new DashboardDeliveryListResource($deliveries),
                    'general_checkups' => $general_checkups,
                    'rps' => $rpsCount,
                    'ngoro' => $ngoroCount,
                    'ctm' => $ctmCount,
                    // 'deliveries' => $deliveries
                ]
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getMonthlyData(Request $request)
    {
        try {
            $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : null;
            $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : null;

            // Jika tidak ada start_date dan end_date, ambil data berdasarkan bulan
            if (!$startDate || !$endDate) {
                // Menentukan jumlah hari dalam bulan ini
                $daysInMonth = Carbon::now()->daysInMonth;
                // Membuat array label dengan format "1 Januari 2024"
                $labels = [];
                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $labels[] = Carbon::create(null, null, $day)->translatedFormat('j F Y');
                }
                // Inisialisasi data untuk grafik
                $onTheWayData = array_fill(0, $daysInMonth, 0);
                $completedData = array_fill(0, $daysInMonth, 0);
                $currentMonth = Carbon::now()->month;
                $currentYear = Carbon::now()->year;
                // Mengambil data pengiriman berdasarkan status dan tanggal
                $deliveriesOnTheWay = Delivery::OTW()
                    ->whereYear('created_at', $currentYear)
                    ->whereMonth('created_at', $currentMonth)
                    ->get();

                $deliveriesCompleted = Delivery::completed()
                    ->whereYear('created_at', $currentYear)
                    ->whereMonth('created_at', $currentMonth)
                    ->get();

                // Mengisi data "on the way"
                foreach ($deliveriesOnTheWay as $delivery) {
                    $dayIndex = Carbon::parse($delivery->created_at)->day - 1;
                    $onTheWayData[$dayIndex]++;
                }

                // Mengisi data "completed"
                foreach ($deliveriesCompleted as $delivery) {
                    $dayIndex = Carbon::parse($delivery->created_at)->day - 1;
                    $completedData[$dayIndex]++;
                }
            } else {
                $labels = [];
                $currentDate = $startDate->copy();
                while ($currentDate->lte($endDate)) {
                    $labels[] = $currentDate->translatedFormat('j F Y');
                    $currentDate->addDay();
                }

                // Inisialisasi array data sesuai tanggal
                $onTheWayData = array_fill(0, count($labels), 0);
                $completedData = array_fill(0, count($labels), 0);

                // Ambil data delivery berdasarkan status dan rentang tanggal
                $deliveriesOnTheWay = Delivery::OTW()
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->get();

                $deliveriesCompleted = Delivery::completed()
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->get();

                // Isi array data sesuai tanggal
                foreach ($deliveriesOnTheWay as $delivery) {
                    $formattedDate = Carbon::parse($delivery->created_at)->translatedFormat('j F Y');
                    $dateIndex = array_search($formattedDate, $labels);
                    if ($dateIndex !== false) {
                        $onTheWayData[$dateIndex]++;
                    }
                }

                foreach ($deliveriesCompleted as $delivery) {
                    $formattedDate = Carbon::parse($delivery->created_at)->translatedFormat('j F Y');
                    $dateIndex = array_search($formattedDate, $labels);
                    if ($dateIndex !== false) {
                        $completedData[$dateIndex]++;
                    }
                }
            }

            // Kembalikan data dalam format JSON
            return response()->json([
                'labels' => $labels,
                'on_the_way' => $onTheWayData,
                'completed' => $completedData,
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }


    public function getTujuanData(Request $request)

    {
        $rpsId = $this->deliveryService->getPoolId(name: 'Relay Point Semarang (RPS)');
        $ngoroId = $this->deliveryService->getPoolId('NVDC Ngoro Mojokerto');
        $ctmId = $this->deliveryService->getPoolId('Custom Multi Unloading');


        try {
            $type = $request->type ?: 'last_month';
            $labels = [];
            $rpsData = [];
            $ngoroData = [];
            $ctmData = [];
            if ($type != 'custom_month') {
                $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : null;
                $endDate = $request->end_date ? Carbon::parse(time: $request->end_date)->endOfDay() : null;
            }
            $periode = "";

            if ($type == 'last_month') {
                $periode = "Periode " . Carbon::now()->translatedFormat('F Y');
                // Menentukan jumlah hari dalam bulan ini
                $daysInMonth = Carbon::now()->daysInMonth;
                // Membuat array label dengan format "1 Januari 2024"
                $labels = [];
                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $labels[] = Carbon::create(null, null, $day)->translatedFormat('j F Y');
                }
                // Inisialisasi data untuk grafik
                $rpsData = array_fill(0, $daysInMonth, 0);
                $ngoroData = array_fill(0, $daysInMonth, 0);
                $ctmData = array_fill(0, $daysInMonth, 0);

                $currentMonth = Carbon::now()->month;
                $currentYear = Carbon::now()->year;

                // dd($rpsId, $ngoroId, $ctmId);
                //rpsId =11
                $deliveriesRps = Delivery::where('destionation_unloading_id', $rpsId)
                    ->whereYear('delivery_date', $currentYear)
                    ->whereMonth('delivery_date', $currentMonth)
                    ->get();

                // dd($currentYear)
                // dd($deliveriesRps);

                $deliveriesNgoro = Delivery::where('destionation_unloading_id', $ngoroId)
                    ->whereYear('delivery_date', $currentYear)
                    ->whereMonth('delivery_date', $currentMonth)
                    ->get();
                $deliveriesCTM = Delivery::where('destionation_unloading_id', $ctmId)
                    ->whereYear('delivery_date', $currentYear)
                    ->whereMonth('delivery_date', $currentMonth)
                    ->get();
                // dd($deliveriesCTM);

                foreach ($deliveriesRps as $delivery) {
                    $dayIndex = Carbon::parse($delivery->delivery_date)->day - 1;
                    $rpsData[$dayIndex]++;
                }

                foreach ($deliveriesNgoro as $delivery) {
                    $dayIndex = Carbon::parse($delivery->delivery_date)->day - 1;
                    $ngoroData[$dayIndex]++;
                }

                foreach ($deliveriesCTM as $delivery) {
                    $dayIndex = Carbon::parse($delivery->delivery_date)->day - 1;
                    $ctmData[$dayIndex]++;
                }
            } else if ($type == 'custom_date') {
                $periode = "Periode " . Carbon::parse($request->start_date)->translatedFormat('j F Y') . " - " . Carbon::parse($request->end_date)->translatedFormat('j F Y');
                $labels = [];
                $currentDate = $startDate->copy();
                while ($currentDate->lte($endDate)) {
                    $labels[] = $currentDate->translatedFormat('j F Y');
                    $currentDate->addDay();
                }

                $rpsData = array_fill(0, count($labels), 0);
                $ngoroData = array_fill(0, count($labels), 0);
                $ctmData = array_fill(0, count($labels), 0);

                $deliveriesRps = Delivery::where('destionation_unloading_id', $rpsId)
                    ->whereBetween('delivery_date', [$startDate, $endDate])
                    ->get();

                $deliveriesNgoro = Delivery::where('destionation_unloading_id', $ngoroId)
                    ->whereBetween('delivery_date', [$startDate, $endDate])
                    ->get();

                $deliveriesCTM = Delivery::where('destionation_unloading_id', $ctmId)
                    ->whereBetween('delivery_date', [$startDate, $endDate])
                    ->get();

                foreach ($deliveriesRps as $delivery) {
                    $formattedDate = Carbon::parse($delivery->delivery_date)->translatedFormat('j F Y');
                    $dateIndex = array_search($formattedDate, $labels);
                    if ($dateIndex !== false) {
                        $rpsData[$dateIndex]++;
                    }
                }

                foreach ($deliveriesNgoro as $delivery) {
                    $formattedDate = Carbon::parse($delivery->delivery_date)->translatedFormat('j F Y');
                    $dateIndex = array_search($formattedDate, $labels);
                    if ($dateIndex !== false) {
                        $ngoroData[$dateIndex]++;
                    }
                }

                foreach ($deliveriesCTM as $delivery) {
                    $formattedDate = Carbon::parse($delivery->delivery_date)->translatedFormat('j F Y');
                    $dateIndex = array_search($formattedDate, $labels);
                    if ($dateIndex !== false) {
                        $ctmData[$dateIndex]++;
                    }
                }
            } else if ($type == 'last_year') {
                $periode = "Periode " . Carbon::now()->translatedFormat('Y');
                // Membuat array label untuk bulan (Januari sampai Desember)
                $labels = [];
                for ($month = 1; $month <= 12; $month++) {
                    $labels[] = Carbon::create(null, $month)->translatedFormat('F'); // 'F' menghasilkan format nama bulan penuh
                }

                // Inisialisasi data untuk grafik
                $rpsData = array_fill(0, 12, 0);
                $ngoroData = array_fill(0, 12, 0);
                $ctmData = array_fill(0, 12, 0);

                $currentYear = Carbon::now()->year;

                // Mengambil data pengiriman untuk RPS
                $deliveriesRps = Delivery::where('destionation_unloading_id', $rpsId)
                    ->whereYear('delivery_date', $currentYear)
                    ->get();

                // Mengambil data pengiriman untuk Ngoro
                $deliveriesNgoro = Delivery::where('destionation_unloading_id', $ngoroId)
                    ->whereYear('delivery_date', $currentYear)
                    ->get();

                // Mengambil data pengiriman untuk CTM
                $deliveriesCTM = Delivery::where('destionation_unloading_id', $ctmId)
                    ->whereYear('delivery_date', $currentYear)
                    ->get();

                // Agregasi data berdasarkan bulan
                foreach ($deliveriesRps as $delivery) {
                    $monthIndex = Carbon::parse($delivery->delivery_date)->month - 1; // Bulan sebagai index array (0-11)
                    $rpsData[$monthIndex]++;
                }

                foreach ($deliveriesNgoro as $delivery) {
                    $monthIndex = Carbon::parse($delivery->delivery_date)->month - 1;
                    $ngoroData[$monthIndex]++;
                }

                foreach ($deliveriesCTM as $delivery) {
                    $monthIndex = Carbon::parse($delivery->delivery_date)->month - 1;
                    $ctmData[$monthIndex]++;
                }
            } else if ($type == 'custom_year') {

                $periode = "Periode " . $request->start_date . " - " . $request->end_date;
                $startYear = $request->start_date;
                $endYear = $request->end_date;


                // Membuat label berdasarkan tahun
                $labels = [];
                for ($year = $startYear; $year <= $endYear; $year++) {
                    $labels[] = $year;
                }

                // Inisialisasi data untuk setiap tahun
                $rpsData = array_fill(0, count($labels), 0);
                $ngoroData = array_fill(0, count($labels), 0);
                $ctmData = array_fill(0, count($labels), 0);

                // Mengambil data pengiriman berdasarkan tahun
                $deliveriesRps = Delivery::where('destionation_unloading_id', $rpsId)
                    // ->whereBetween('delivery_date', values: [Carbon::parse($startYear)->startOfYear(), Carbon::parse($endYear)->endOfYear()])
                    ->whereYear('delivery_date', '>=', $startYear)
                    ->whereYear('delivery_date', '<=', $endYear)
                    ->get(['delivery_date', 'delivery_number']);

                $deliveriesNgoro = Delivery::where('destionation_unloading_id', $ngoroId)
                    ->whereYear('delivery_date', '>=', $startYear)
                    ->whereYear('delivery_date', '<=', $endYear)
                    ->get(['delivery_date', 'delivery_number']);

                $deliveriesCTM = Delivery::where('destionation_unloading_id', $ctmId)
                    ->whereYear('delivery_date', '>=', $startYear)
                    ->whereYear('delivery_date', '<=', $endYear)
                    ->get(['delivery_date', 'delivery_number']);

                // Memasukkan data RPS berdasarkan tahun
                foreach ($deliveriesRps as $delivery) {
                    // $year = Carbon::parse($delivery->delivery_date)->year;
                    $year = Carbon::parse($delivery->delivery_date)->format('Y');
                    // $year = $delivery->delivery_date->format('Y');
                    $dateIndex = array_search($year, $labels);
                    if ($dateIndex !== false) {
                        $rpsData[$dateIndex]++;
                    }
                }

                // Memasukkan data Ngoro berdasarkan tahun
                foreach ($deliveriesNgoro as $delivery) {
                    // $year = Carbon::parse($delivery->delivery_date)->year;
                    $year = Carbon::parse($delivery->delivery_date)->format('Y');
                    // $year = $delivery->delivery_date->format('Y');

                    $dateIndex = array_search($year, $labels);
                    if ($dateIndex !== false) {
                        $ngoroData[$dateIndex]++;  // Tambahkan jika ada pengiriman di tahun tersebut
                    }
                }

                // Memasukkan data CTM berdasarkan tahun
                foreach ($deliveriesCTM as $delivery) {
                    // $year = Carbon::parse($delivery->delivery_date)->year;
                    $year = Carbon::parse($delivery->delivery_date)->format('Y');
                    // $year = $delivery->delivery_date->format('Y');
                    $dateIndex = array_search($year, $labels);
                    if ($dateIndex !== false) {
                        $ctmData[$dateIndex]++;  // Tambahkan jika ada pengiriman di tahun tersebut
                    }
                }
            } else if ($type == 'custom_month') {
                $formatStartDate = Carbon::createFromFormat('m-Y', $request->start_date);
                $formatEndDate = Carbon::createFromFormat('m-Y', $request->end_date);

                $periode = "Periode " . $formatStartDate->translatedFormat('F Y') . " - " . $formatEndDate->translatedFormat('F Y');
                $startMonth = Carbon::createFromFormat('m-Y', $request->start_date); // Format input: 1-2024
                $endMonth = Carbon::createFromFormat('m-Y', $request->end_date);     // Format input: 5-2024

                // Membuat label berdasarkan bulan
                $labels = [];
                $currentMonth = $startMonth->copy();
                while ($currentMonth->lte($endMonth)) {
                    $labels[] = $currentMonth->format('F Y'); // Format: Januari 2024, Februari 2024, dll.
                    $currentMonth->addMonth();
                }

                // Inisialisasi data untuk setiap bulan
                $rpsData = array_fill(0, count($labels), 0);
                $ngoroData = array_fill(0, count($labels), 0);
                $ctmData = array_fill(0, count($labels), 0);

                // Mengambil data pengiriman berdasarkan bulan
                $deliveriesRps = Delivery::where('destionation_unloading_id', $rpsId)
                    ->whereBetween('delivery_date', [$startMonth->startOfMonth(), $endMonth->endOfMonth()])
                    ->get();

                $deliveriesNgoro = Delivery::where('destionation_unloading_id', $ngoroId)
                    ->whereBetween('delivery_date', [$startMonth->startOfMonth(), $endMonth->endOfMonth()])
                    ->get();

                $deliveriesCTM = Delivery::where('destionation_unloading_id', $ctmId)
                    ->whereBetween('delivery_date', [$startMonth->startOfMonth(), $endMonth->endOfMonth()])
                    ->get();

                // Memasukkan data RPS berdasarkan bulan
                foreach ($deliveriesRps as $delivery) {
                    $monthYear = Carbon::parse($delivery->delivery_date)->format('F Y');
                    $dateIndex = array_search($monthYear, $labels);
                    if ($dateIndex !== false) {
                        $rpsData[$dateIndex]++;  // Misalnya 1 jika ada pengiriman di bulan tersebut
                    }
                }

                // Memasukkan data Ngoro berdasarkan bulan
                foreach ($deliveriesNgoro as $delivery) {
                    $monthYear = Carbon::parse($delivery->delivery_date)->format('F Y');
                    $dateIndex = array_search($monthYear, $labels);
                    if ($dateIndex !== false) {
                        $ngoroData[$dateIndex]++;  // Tambahkan jika ada pengiriman di bulan tersebut
                    }
                }

                // Memasukkan data CTM berdasarkan bulan
                foreach ($deliveriesCTM as $delivery) {
                    $monthYear = Carbon::parse($delivery->delivery_date)->format('F Y');
                    $dateIndex = array_search($monthYear, $labels);
                    if ($dateIndex !== false) {
                        $ctmData[$dateIndex]++;  // Tambahkan jika ada pengiriman di bulan tersebut
                    }
                }
            }

            // Kembalikan data dalam format JSON
            return response()->json([
                'labels' => $labels,
                'rps' => $rpsData,
                'ngoro' => $ngoroData,
                'ctm' => $ctmData,
                'periode' => $periode
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
    public function getDriverCount(Request $request)
    {
        try {
            $type = $request->type;
            $start_date = Carbon::now()->startOfMonth();
            $end_date = Carbon::now()->endOfMonth();

            if ($type != 'custom_month') {
                $start_date = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : $start_date;
                $end_date = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : $end_date;
            }

            if ($type == 'last_month') {
                $start_date = Carbon::now()->startOfMonth();
                $end_date = Carbon::now()->endOfMonth();
            } else if ($type == 'last_year') {
                $start_date = Carbon::now()->startOfYear();
                $end_date = Carbon::now()->endOfYear();
            } else if ($type == 'custom_date') {
                $start_date = Carbon::parse($request->start_date)->startOfDay();
                $end_date = Carbon::parse($request->end_date)->endOfDay();
            } else if ($type == 'custom_year') {
                $start_date = Carbon::parse($request->start_date)->startOfYear();
                $end_date = Carbon::parse($request->end_date)->endOfYear();
            } else if ($type == 'custom_month') {
                $formatstart_date = Carbon::createFromFormat('m-Y', $request->start_date);
                $formatend_date = Carbon::createFromFormat('m-Y', $request->end_date);
                $start_date = $formatstart_date->startOfMonth();
                $end_date = $formatend_date->endOfMonth();
            }




            // if ($start_date && $end_date) {
            $driverCounts = DB::table('delivery_driver_checks')
                ->whereBetween('created_at', [$start_date, $end_date])
                ->select('driver_id as id');
            $trailersWithDeliveriesCount = Trailer::select('id', 'plate_number', 'type')
                ->whereHas('delivery', function ($query) use ($start_date, $end_date) {
                    $query->whereBetween('created_at', [$start_date, $end_date]);
                })
                ->withCount(['delivery' => function ($query) use ($start_date, $end_date) {
                    $query->whereBetween('created_at', [$start_date, $end_date]);
                }])
                ->orderBy('delivery_count', 'desc')
                ->get();
            // hitung
            // } else {
            //     $driverCounts = DB::table('delivery_driver_checks')
            //         ->select('driver_id as id');

            //     $trailersWithDeliveriesCount = Trailer::select('plate_number', 'type')
            //         ->withCount('delivery')
            //         ->having('delivery_count', '>', 0)  // Hanya ambil trailer yang memiliki deliveries
            //         ->orderBy('delivery_count', 'desc')
            //         ->get(['plate_number', 'type', 'delivery_count']);
            // }
            $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
            $resultsQuery = DB::table(DB::raw("({$driverCounts->toSql()}) as combined"))
                ->mergeBindings($driverCounts)
                ->join('drivers', 'drivers.id', '=', 'combined.id');
            if ($activeCompanyId) {
                $resultsQuery->where('drivers.company_id', $activeCompanyId);
            }
            $results = $resultsQuery
                ->select('drivers.name', 'combined.id', DB::raw('count(*) as jumlah'))
                ->groupBy('drivers.name', 'combined.id')
                ->orderBy('jumlah', 'desc')
                ->limit(10)
                ->get();


            // GET 5 FAILED WAC - Optimized: Query langsung ke database dengan JOIN
            // Note: Table names use 'trailler' (double L) - typo in database
            $failedWacQuery = DB::table('delivery_trailer_check_answers')
                ->join('trailler_question_choices', 'delivery_trailer_check_answers.trailer_question_choice_id', '=', 'trailler_question_choices.id')
                ->join('trailler_questions', 'delivery_trailer_check_answers.trailer_question_id', '=', 'trailler_questions.id')
                ->join('delivery_trailer_check_questions', 'delivery_trailer_check_answers.delivery_trailer_check_question_id', '=', 'delivery_trailer_check_questions.id')
                ->join('trailler_title_questions', 'delivery_trailer_check_questions.trailer_title_question_id', '=', 'trailler_title_questions.id')
                ->join('delivery_trailer_checks', 'delivery_trailer_check_questions.delivery_trailer_check_id', '=', 'delivery_trailer_checks.id')
                ->join('deliveries', 'delivery_trailer_checks.delivery_id', '=', 'deliveries.id')
                ->join('drivers as driver', 'deliveries.driver_id', '=', 'driver.id')
                ->join('drivers as assistant', 'deliveries.assistant_driver_id', '=', 'assistant.id')
                ->where('trailler_question_choices.value', 0);
            if ($activeCompanyId) {
                $failedWacQuery->where('deliveries.company_id', $activeCompanyId);
            }
            $filtered_data = $failedWacQuery
                ->orderBy('delivery_trailer_checks.created_at', 'desc')
                ->limit(5)
                ->select([
                    'delivery_trailer_checks.id as delivery_trailer_check_id',
                    'deliveries.id as delivery_id',
                    'deliveries.delivery_number',
                    'deliveries.delivery_date',
                    'driver.name as driver',
                    'assistant.name as assistantDriver',
                    'trailler_title_questions.name as question_name',
                    'delivery_trailer_check_questions.note',
                    'trailler_questions.question',
                    'trailler_question_choices.text as answer_text',
                    'trailler_question_choices.value as answer_value',
                ])
                ->get()
                ->map(function ($item) {
                    return [
                        'delivery_trailer_check_id' => $item->delivery_trailer_check_id,
                        'delivery_id' => $item->delivery_id,
                        'delivery_number' => $item->delivery_number,
                        'delivery_date' => $item->delivery_date,
                        'driver' => $item->driver,
                        'assistantDriver' => $item->assistantDriver,
                        'question_name' => $item->question_name,
                        'note' => $item->note ?? '-',
                        'question' => $item->question,
                        'answer_text' => $item->answer_text,
                        'answer_value' => $item->answer_value,
                    ];
                })
                ->toArray();

            // END GET 5 FAILED WAC


            return response()->json(
                [
                    'data' => [
                        'driver_count' => $results,
                        'incident_report' => $this->incidentReportService->getDashboardData($request),
                        'trailer_count' => $trailersWithDeliveriesCount,
                        'failed_wac' => $filtered_data
                    ]
                ]
            );
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getDataExpiredTrailer()
    {
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');
        // SIM
        // drivers license_expires
        $driverExpiredCount = Driver::where('license_expires', '<', $today)->count();
        $driverAlmostExpiredCount = Driver::whereBetween('license_expires', [$today, $oneMonthAfter])->count();
        // STNK
        $stnkExpiredCount = Trailer::where('stnk_expired', '<', $today)->count();
        $stnkAlmostExpiredCount = Trailer::whereBetween('stnk_expired', [$today, $oneMonthAfter])->count();
        // KIR
        $kirExpiredCount = Trailer::where('kir_expired', '<', $today)->count();
        $kirAlmostExpiredCount = Trailer::whereBetween('kir_expired', [$today, $oneMonthAfter])->count();
        // BPKB
        $bpkbExpiredCount = Trailer::where('bpkb_expired', '<', $today)->count();
        $bpkbAlmostExpiredCount = Trailer::whereBetween('bpkb_expired', [$today, $oneMonthAfter])->count();
        // CC Assurance
        $ccExpiredCount = Trailer::where('cc_assurance_expired', '<', $today)->count();
        $ccAlmostExpiredCount = Trailer::whereBetween('cc_assurance_expired', [$today, $oneMonthAfter])->count();
        $general_checkups = $this->trailerService->getGeneralCheckup();

        $totalAll = $stnkExpiredCount + $stnkAlmostExpiredCount + $kirExpiredCount + $kirAlmostExpiredCount + $bpkbExpiredCount + $bpkbAlmostExpiredCount + $ccExpiredCount + $ccAlmostExpiredCount + $driverExpiredCount + $driverAlmostExpiredCount += count($general_checkups);

        $incident = IncidentReport::with(['trailer'])
            ->where('status', '!=', 'close')
            ->where('status', '!=', 'resolved')
            ->where('trailer_id', '!=', null)
            ->where('resolved_at', null);


        return response()->json([
            'data' => [
                'stnk_expired' => $stnkExpiredCount,
                'stnk_almost_expired' => $stnkAlmostExpiredCount,
                'kir_expired' => $kirExpiredCount,
                'kir_almost_expired' => $kirAlmostExpiredCount,
                'bpkb_expired' => $bpkbExpiredCount,
                'bpkb_almost_expired' => $bpkbAlmostExpiredCount,
                'cc_expired' => $ccExpiredCount,
                'cc_almost_expired' => $ccAlmostExpiredCount,

                'driver_expired' => $driverExpiredCount,
                'driver_almost_expired' => $driverAlmostExpiredCount,
                'total_all' => $totalAll,
                'incident_report' => $incident->count(),
            ]
        ]);
    }

    public function stnkEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/StnkExpired', [
            "title" => 'STNK Expired List',
        ]);
    }
    public function getStnkExpired()
    {
        $today = Carbon::now()->format('Y-m-d');

        $stnkTrailer = Trailer::where('stnk_expired', '<=', $today)
            ->orderBy('stnk_expired', 'asc')
            ->paginate(10, ['plate_number', 'stnk_expired', 'stnk_number']);

        return response()->json([
            'data' => $stnkTrailer->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get STNK Trailer lists',
                'pagination' => [
                    'total' => $stnkTrailer->total(),
                    'count' => $stnkTrailer->count(),
                    'per_page' => (int)$stnkTrailer->perPage(),
                    'current_page' => $stnkTrailer->currentPage(),
                    'total_pages' => $stnkTrailer->lastPage(),
                    'links' => [
                        'next' => $stnkTrailer->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function stnkAEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/StnkAlmost', [
            "title" => 'STNK Almost Expired List',
        ]);
    }
    public function getStnkAlmostExpired()
    {
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');

        $stnkTrailer = Trailer::whereBetween('stnk_expired', [$today, $oneMonthAfter])
            ->orderBy('stnk_expired', 'asc')
            ->paginate(10, ['plate_number', 'stnk_expired', 'stnk_number']);

        return response()->json([
            'data' => $stnkTrailer->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get STNK Trailer lists',
                'pagination' => [
                    'total' => $stnkTrailer->total(),
                    'count' => $stnkTrailer->count(),
                    'per_page' => (int)$stnkTrailer->perPage(),
                    'current_page' => $stnkTrailer->currentPage(),
                    'total_pages' => $stnkTrailer->lastPage(),
                    'links' => [
                        'next' => $stnkTrailer->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function simEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/SimExpired', [
            "title" => 'SIM Expired List',
        ]);
    }

    public function getSimExpired()
    {
        $today = Carbon::now()->format('Y-m-d');

        $licenseDrivers = Driver::where('license_expires', '<', $today)
            ->orderBy('license_expires', 'asc')
            ->paginate(10, ['name', 'license_expires', 'license_number']);

        return response()->json([
            'data' => $licenseDrivers->items(), // Menampilkan langsung data dari model Driver
            'meta' => [
                'success' => true,
                'message' => 'Success get SIM Driver lists',
                'pagination' => [
                    'total' => $licenseDrivers->total(),
                    'count' => $licenseDrivers->count(),
                    'per_page' => (int)$licenseDrivers->perPage(),
                    'current_page' => $licenseDrivers->currentPage(),
                    'total_pages' => $licenseDrivers->lastPage(),
                    'links' => [
                        'next' => $licenseDrivers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function simAEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/SimAlmost', [
            "title" => 'SIM Almost Expired List',
        ]);
    }

    public function getSimAlmostExpired()
    {
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');


        $licenseDrivers = Driver::whereBetween('license_expires', [$today, $oneMonthAfter])
            ->orderBy('license_expires', 'asc')
            ->paginate(10, ['name', 'license_expires', 'license_number']);

        return response()->json([
            'data' => $licenseDrivers->items(), // Menampilkan langsung data dari model Driver
            'meta' => [
                'success' => true,
                'message' => 'Success get SIM Driver lists',
                'pagination' => [
                    'total' => $licenseDrivers->total(),
                    'count' => $licenseDrivers->count(),
                    'per_page' => (int)$licenseDrivers->perPage(),
                    'current_page' => $licenseDrivers->currentPage(),
                    'total_pages' => $licenseDrivers->lastPage(),
                    'links' => [
                        'next' => $licenseDrivers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function kirEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/KirExpired', [
            "title" => 'KIR Expired List',
        ]);
    }

    public function getKirExpired()
    {
        $today = Carbon::now()->format('Y-m-d');

        $kirTrailers = Trailer::where('kir_expired', '<', $today)
            ->orderBy('kir_expired', 'asc')
            ->paginate(10, ['plate_number', 'kir_expired', 'kir_number']);

        return response()->json([
            'data' => $kirTrailers->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get KIR Trailer lists',
                'pagination' => [
                    'total' => $kirTrailers->total(),
                    'count' => $kirTrailers->count(),
                    'per_page' => (int)$kirTrailers->perPage(),
                    'current_page' => $kirTrailers->currentPage(),
                    'total_pages' => $kirTrailers->lastPage(),
                    'links' => [
                        'next' => $kirTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function kirAEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/KirAlmost', [
            "title" => 'KIR Almost Expired List',
        ]);
    }
    public function getKirAlmostExpired()
    {
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');

        $kirTrailers = Trailer::whereBetween('kir_expired', [$today, $oneMonthAfter])
            ->orderBy('kir_expired', 'asc')
            ->paginate(10, ['plate_number', 'kir_expired', 'kir_number']);

        return response()->json([
            'data' => $kirTrailers->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get KIR Trailer lists',
                'pagination' => [
                    'total' => $kirTrailers->total(),
                    'count' => $kirTrailers->count(),
                    'per_page' => (int)$kirTrailers->perPage(),
                    'current_page' => $kirTrailers->currentPage(),
                    'total_pages' => $kirTrailers->lastPage(),
                    'links' => [
                        'next' => $kirTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function bpkbEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/BpkbExpired', [
            "title" => 'BPKB Expired List',
        ]);
    }
    public function getBpkbExpired()
    {
        $today = Carbon::now()->format('Y-m-d');

        $bpkbTrailers = Trailer::where('bpkb_expired', '<', $today)
            ->orderBy('bpkb_expired', 'asc')
            ->paginate(10, ['plate_number', 'bpkb_expired', 'bpkb_number']);

        return response()->json([
            'data' => $bpkbTrailers->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get BPKB Trailer lists',
                'pagination' => [
                    'total' => $bpkbTrailers->total(),
                    'count' => $bpkbTrailers->count(),
                    'per_page' => (int)$bpkbTrailers->perPage(),
                    'current_page' => $bpkbTrailers->currentPage(),
                    'total_pages' => $bpkbTrailers->lastPage(),
                    'links' => [
                        'next' => $bpkbTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function bpkbAEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/BpkbAlmost', [
            "title" => 'BPKB Almost Expired List',
        ]);
    }
    public function getBpkbAlmostExpired()
    {
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');

        $bpkbTrailers = Trailer::whereBetween('bpkb_expired', [$today, $oneMonthAfter])
            ->orderBy('bpkb_expired', 'asc')
            ->paginate(10, ['plate_number', 'bpkb_expired', 'bpkb_number']);

        return response()->json([
            'data' => $bpkbTrailers->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get BPKB Trailer lists',
                'pagination' => [
                    'total' => $bpkbTrailers->total(),
                    'count' => $bpkbTrailers->count(),
                    'per_page' => (int)$bpkbTrailers->perPage(),
                    'current_page' => $bpkbTrailers->currentPage(),
                    'total_pages' => $bpkbTrailers->lastPage(),
                    'links' => [
                        'next' => $bpkbTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function ccEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/CcExpired', [
            "title" => 'CC Expired List',
        ]);
    }
    public function getCCExpired()
    {
        $today = Carbon::now()->format('Y-m-d');

        $ccTrailers = Trailer::where('cc_assurance_expired', '<', $today)
            ->orderBy('cc_assurance_expired', 'asc')
            ->paginate(10, ['plate_number', 'cc_assurance_expired', 'cc_assurance_number', 'insurance_type']);

        return response()->json([
            'data' => $ccTrailers->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get CC Assurance Trailer lists',
                'pagination' => [
                    'total' => $ccTrailers->total(),
                    'count' => $ccTrailers->count(),
                    'per_page' => (int)$ccTrailers->perPage(),
                    'current_page' => $ccTrailers->currentPage(),
                    'total_pages' => $ccTrailers->lastPage(),
                    'links' => [
                        'next' => $ccTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
    public function ccAEIndex()
    {
        return Inertia::render($this->source . 'dashboard/expired/CcAlmost', [
            "title" => 'CC Almost Expired List',
        ]);
    }
    public function getCCAlmostExpired()
    {
        $today = Carbon::now()->format('Y-m-d');
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');

        $ccTrailers = Trailer::whereBetween('cc_assurance_expired', [$today, $oneMonthAfter])
            ->orderBy('cc_assurance_expired', 'asc')
            ->paginate(10, ['plate_number', 'cc_assurance_expired', 'cc_assurance_number', 'insurance_type']);

        return response()->json([
            'data' => $ccTrailers->items(), // Menampilkan langsung data dari model Trailer
            'meta' => [
                'success' => true,
                'message' => 'Success get CC Assurance Trailer lists',
                'pagination' => [
                    'total' => $ccTrailers->total(),
                    'count' => $ccTrailers->count(),
                    'per_page' => (int)$ccTrailers->perPage(),
                    'current_page' => $ccTrailers->currentPage(),
                    'total_pages' => $ccTrailers->lastPage(),
                    'links' => [
                        'next' => $ccTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }
}
