<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Utility\Dashboard\GetNotificationMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Models\Driver;
use App\Models\IncidentReport;
use App\Models\Trailer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;

class NotificationController extends AdminBaseController
{
    protected $getNotificationMenuAction;

    public function __construct(GetNotificationMenuAction $getNotificationMenuAction)
    {
        $this->getNotificationMenuAction = $getNotificationMenuAction;
    }

    public function stnkIndex()
    {
        return Inertia::render($this->source . 'dashboard/notification/stnk/Index', [
            "title" => 'STNK Notification',
            "additional" => [
                'menu' => $this->getNotificationMenuAction->handle()
            ]
        ]);
    }

    public function kirIndex()
    {
        return Inertia::render($this->source . 'dashboard/notification/kir/Index', [
            "title" => 'KIR Notification',
            "additional" => [
                'menu' => $this->getNotificationMenuAction->handle()
            ]
        ]);
    }

    public function bpkbIndex()
    {
        return Inertia::render($this->source . 'dashboard/notification/bpkb/Index', [
            "title" => 'BPKB Notification',
            "additional" => [
                'menu' => $this->getNotificationMenuAction->handle()
            ]
        ]);
    }
    public function simIndex()
    {
        return Inertia::render($this->source . 'dashboard/notification/sim/Index', [
            "title" => 'SIM Notification',
            "additional" => [
                'menu' => $this->getNotificationMenuAction->handle()
            ]
        ]);
    }

    public function ccIndex()
    {
        return Inertia::render($this->source . 'dashboard/notification/cc/Index', [
            "title" => 'CC Notification',
            "additional" => [
                'menu' => $this->getNotificationMenuAction->handle()
            ]
        ]);
    }

    public function generalCheckupIndex()
    {
        return Inertia::render($this->source . 'dashboard/notification/general-checkup/Index', [
            "title" => 'General Checkup Notification',
            "additional" => [
                'menu' => $this->getNotificationMenuAction->handle()
            ]
        ]);
    }

    public function abnormalIndex()
    {
        return Inertia::render($this->source . 'dashboard/notification/abnormal/Index', [
            "title" => 'Informasi Abnormal Notification',
            "additional" => [
                'menu' => $this->getNotificationMenuAction->handle()
            ]
        ]);
    }

    public function getAbnormal()
    {
        $query = IncidentReport::with(['trailer'])
            ->where('status', '!=', 'close')
            ->where('status', '!=', 'resolved')
            ->where('trailer_id', '!=', null)
            ->where('resolved_at', null);

        $paginatedTrailers = $query->latest()->paginate(10);
        $perPage = 10;

        return response()->json([
            'data' => $paginatedTrailers->items(),
            'meta' => [
                'success' => true,
                'message' => 'Success get Abnormal Incident Reports',
                'pagination' => [
                    'total' => $paginatedTrailers->total(), // Jumlah item setelah filter
                    'count' => $paginatedTrailers->count(),
                    'per_page' => (int)$perPage,
                    'current_page' => $paginatedTrailers->currentPage(),
                    'total_pages' => $paginatedTrailers->lastPage(),
                    'links' => [
                        'next' => $paginatedTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }




    public function getGeneralCheckup($perPage = 10)
    {
        $trailers = Trailer::whereNotNull('general_checkup')
            ->get()
            ->map(function ($trailer) {
                $trailer->after_2_month = date('Y-m-d', strtotime($trailer->general_checkup . ' +2 months'));
                $trailer->after_2_month_before_1_week = date('Y-m-d', strtotime($trailer->after_2_month . ' -1 week'));
                return $trailer;
            });

        $filteredTrailers = $trailers->filter(function ($trailer) {
            $oneWeekBefore = $trailer->after_2_month_before_1_week;
            $afterTwoMonths = $trailer->after_2_month;
            $today = date('Y-m-d');

            return ($today >= $oneWeekBefore && $today <= $afterTwoMonths) || ($today > $afterTwoMonths);
        });

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $items = $filteredTrailers->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $paginatedTrailers = new LengthAwarePaginator($items, $filteredTrailers->count(), $perPage, $currentPage, [
            'path' => LengthAwarePaginator::resolveCurrentPath()
        ]);

        // Membuat response JSON sesuai format yang diminta
        return response()->json([
            'data' => $paginatedTrailers->items(),
            'meta' => [
                'success' => true,
                'message' => 'Success get General Checkup list',
                'pagination' => [
                    'total' => $paginatedTrailers->total(), // Jumlah item setelah filter
                    'count' => $paginatedTrailers->count(),
                    'per_page' => (int)$perPage,
                    'current_page' => $paginatedTrailers->currentPage(),
                    'total_pages' => $paginatedTrailers->lastPage(),
                    'links' => [
                        'next' => $paginatedTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }





    public function getExpiredSim(Request $request)
    {
        $today = Carbon::now()->format('Y-m-d');
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');

        // Ambil filter dari request, default null jika tidak ada filter
        $filter = $request->filter;

        $perPage = 10; // Jumlah item per halaman

        // Query dasar untuk SIM yang hampir habis atau habis
        $licenseDriversQuery = Driver::query();

        // Logika filter berdasarkan status
        if ($filter === 'hampir_habis') {
            // Filter untuk SIM yang "Hampir Habis"
            $licenseDriversQuery->whereBetween('license_expires', [$today, $oneMonthAfter]);
        } elseif ($filter === 'habis') {
            // Filter untuk SIM yang "Habis"
            $licenseDriversQuery->where('license_expires', '<', $today);
        } else {
            // Jika tidak ada filter, ambil semua yang hampir habis dan habis
            $licenseDriversQuery->whereBetween('license_expires', [$today, $oneMonthAfter])
                ->orWhere('license_expires', '<', $today);
        }

        // Order by tanggal expired paling awal
        $licenseDriversQuery->orderBy('license_expires', 'asc');

        // Paginate dan proses data
        $licenseDrivers = $licenseDriversQuery->paginate($perPage, ['name', 'license_expires', 'license_number', 'id'])
            ->through(function ($driver) use ($today, $oneMonthAfter) {
                $licenseExpiredDate = Carbon::parse($driver->license_expires);
                $driver->license_status = $licenseExpiredDate->between($today, $oneMonthAfter)
                    ? 'Hampir Habis'
                    : 'Habis';
                return $driver;
            });

        // Hitung jumlah driver yang habis dan hampir habis
        $driverExpiredCount = Driver::where('license_expires', '<', $today)->count();
        $driverAlmostExpiredCount = Driver::whereBetween('license_expires', [$today, $oneMonthAfter])->count();

        // Return response JSON
        return response()->json([
            'data' => [
                'data' => $licenseDrivers->values()->all(),
                'count' => [
                    'expired' => $driverExpiredCount,
                    'almost_expired' => $driverAlmostExpiredCount
                ],
            ], // Data yang dipaginasi dan difilter

            'meta' => [
                'success' => true,
                'message' => 'Success get Driver license status list',
                'pagination' => [
                    'total' => $licenseDrivers->total(), // Jumlah item setelah filter
                    'count' => $licenseDrivers->count(),
                    'per_page' => (int)$perPage,
                    'current_page' => $licenseDrivers->currentPage(),
                    'total_pages' => $licenseDrivers->lastPage(),
                    'links' => [
                        'next' => $licenseDrivers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }



    public function getExpiredStnk(Request $request)
    {
        $today = Carbon::now()->format('Y-m-d');
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');
        $perPage = 10; // Sesuaikan jumlah item per halaman

        // Ambil filter dari request, default null jika tidak ada filter
        $filter = $request->filter;

        // Query dasar untuk STNK yang hampir habis atau habis
        $stnkTrailersQuery = Trailer::query();

        // Logika filter berdasarkan status
        if ($filter === 'hampir_habis') {
            // Filter untuk STNK yang "Hampir Habis"
            $stnkTrailersQuery->whereBetween('stnk_expired', [$today, $oneMonthAfter]);
        } elseif ($filter === 'habis') {
            // Filter untuk STNK yang "Habis"
            $stnkTrailersQuery->where('stnk_expired', '<', $today);
        } else {
            // Jika tidak ada filter, ambil semua yang hampir habis dan habis
            $stnkTrailersQuery->whereBetween('stnk_expired', [$today, $oneMonthAfter])
                ->orWhere('stnk_expired', '<', $today);
        }

        // Order by tanggal expired paling awal
        $stnkTrailersQuery->orderBy('stnk_expired', 'asc');
        // Ambil data yang dipaginasi
        $stnkTrailers = $stnkTrailersQuery->paginate($perPage, ['plate_number', 'stnk_expired', 'stnk_number', 'id'])
            ->through(function ($trailer) use ($today, $oneMonthAfter) {
                $stnkExpiredDate = Carbon::parse($trailer->stnk_expired);
                $trailer->stnk_status = $stnkExpiredDate->between($today, $oneMonthAfter)
                    ? 'Hampir Habis'
                    : 'Habis';
                return $trailer;
            });



        // count
        $stnkExpiredCount = Trailer::where('stnk_expired', '<', $today)->count();
        $stnkAlmostExpiredCount = Trailer::whereBetween('stnk_expired', [$today, $oneMonthAfter])->count();


        // Return dalam bentuk JSON dengan informasi paginasi
        return response()->json([
            'data' => [
                'data' =>  $stnkTrailers->items(),
                'count' => [
                    'expired' => $stnkExpiredCount,
                    'almost_expired' => $stnkAlmostExpiredCount
                ],
            ], // Data yang dipaginasi dan difilter

            'meta' => [
                'success' => true,
                'message' => 'Success get STNK Trailer lists',
                'pagination' => [
                    'total' => $stnkTrailers->total(),
                    'count' => $stnkTrailers->count(),
                    'per_page' => (int)$stnkTrailers->perPage(),
                    'current_page' => $stnkTrailers->currentPage(),
                    'total_pages' => $stnkTrailers->lastPage(),
                    'links' => [
                        'next' => $stnkTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }


    public function getExpiredKir(Request $request)
    {
        $today = Carbon::now()->format('Y-m-d');
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');

        // Ambil filter dari request, default null jika tidak ada filter
        $filter = $request->filter;

        $perPage = 10; // Jumlah item per halaman

        // Query dasar untuk KIR yang hampir habis atau habis
        $kirTrailersQuery = Trailer::query();

        // Logika filter berdasarkan status
        if ($filter === 'hampir_habis') {
            $kirTrailersQuery->whereBetween('kir_expired', [$today, $oneMonthAfter]);
        } elseif ($filter === 'habis') {
            $kirTrailersQuery->where('kir_expired', '<', $today);
        } else {
            $kirTrailersQuery->whereBetween('kir_expired', [$today, $oneMonthAfter])
                ->orWhere('kir_expired', '<', $today);
        }

        // Order by tanggal expired paling awal
        $kirTrailersQuery->orderBy('kir_expired', 'asc');

        // Paginate dan proses data
        $kirTrailers = $kirTrailersQuery->paginate($perPage, ['plate_number', 'kir_expired', 'kir_number', 'id'])
            ->through(function ($trailer) use ($today, $oneMonthAfter) {
                $kirExpiredDate = Carbon::parse($trailer->kir_expired);
                $trailer->kir_status = $kirExpiredDate->between($today, $oneMonthAfter)
                    ? 'Hampir Habis'
                    : 'Habis';
                return $trailer;
            });

        // count
        $kirExpiredCount = Trailer::where('kir_expired', '<', $today)->count();
        $kirAlmostExpiredCount = Trailer::whereBetween('kir_expired', [$today, $oneMonthAfter])->count();

        // Return response JSON dengan metadata paginasi
        return response()->json([
            'data' => [
                'data' => $kirTrailers->values()->all(),
                'count' => [
                    'expired' => $kirExpiredCount,
                    'almost_expired' => $kirAlmostExpiredCount
                ],
            ],
            'meta' => [
                'success' => true,
                'message' => 'Success get KIR Trailer status list',
                'pagination' => [
                    'total' => $kirTrailers->total(),
                    'count' => $kirTrailers->count(),
                    'per_page' => (int)$perPage,
                    'current_page' => $kirTrailers->currentPage(),
                    'total_pages' => $kirTrailers->lastPage(),
                    'links' => [
                        'next' => $kirTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }


    public function getExpiredBpkb(Request $request)
    {
        $today = Carbon::now()->format('Y-m-d');
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');

        // Ambil filter dari request, default null jika tidak ada filter
        $filter = $request->filter;

        $perPage = 10; // Jumlah item per halaman

        // Query dasar untuk BPKB yang hampir habis atau habis
        $bpkbTrailersQuery = Trailer::query();

        // Logika filter berdasarkan status
        if ($filter === 'hampir_habis') {
            $bpkbTrailersQuery->whereBetween('bpkb_expired', [$today, $oneMonthAfter]);
        } elseif ($filter === 'habis') {
            $bpkbTrailersQuery->where('bpkb_expired', '<', $today);
        } else {
            $bpkbTrailersQuery->whereBetween('bpkb_expired', [$today, $oneMonthAfter])
                ->orWhere('bpkb_expired', '<', $today);
        }

        // Order by tanggal expired paling awal
        $bpkbTrailersQuery->orderBy('bpkb_expired', 'asc');

        // Paginate dan proses data
        $bpkbTrailers = $bpkbTrailersQuery->paginate($perPage, ['plate_number', 'bpkb_expired', 'bpkb_number', 'id'])
            ->through(function ($trailer) use ($today, $oneMonthAfter) {
                $bpkbExpiredDate = Carbon::parse($trailer->bpkb_expired);
                $trailer->bpkb_status = $bpkbExpiredDate->between($today, $oneMonthAfter)
                    ? 'Hampir Habis'
                    : 'Habis';
                return $trailer;
            });

        //count
        $bpkbExpiredCount = Trailer::where('bpkb_expired', '<', $today)->count();
        $bpkbAlmostExpiredCount = Trailer::whereBetween('bpkb_expired', [$today, $oneMonthAfter])->count();

        // Return response JSON dengan metadata paginasi
        return response()->json([
            'data' => [
                'data' => $bpkbTrailers->values()->all(),
                'count' => [
                    'expired' => $bpkbExpiredCount,
                    'almost_expired' => $bpkbAlmostExpiredCount
                ],
            ],
            'meta' => [
                'success' => true,
                'message' => 'Success get BPKB Trailer status list',
                'pagination' => [
                    'total' => $bpkbTrailers->total(),
                    'count' => $bpkbTrailers->count(),
                    'per_page' => (int)$perPage,
                    'current_page' => $bpkbTrailers->currentPage(),
                    'total_pages' => $bpkbTrailers->lastPage(),
                    'links' => [
                        'next' => $bpkbTrailers->nextPageUrl()
                    ]
                ]
            ]
        ]);
    }



    public function getExpiredCC(Request $request)
    {
        $today = Carbon::now()->format('Y-m-d');
        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');

        // Ambil filter dari request, default null jika tidak ada filter
        $filter = $request->filter;

        $perPage = 10; // Jumlah item per halaman

        // Query dasar untuk CC yang hampir habis atau habis
        $ccTrailersQuery = Trailer::query();

        // Logika filter berdasarkan status
        if ($filter === 'hampir_habis') {
            $ccTrailersQuery->whereBetween('cc_assurance_expired', [$today, $oneMonthAfter]);
        } elseif ($filter === 'habis') {
            $ccTrailersQuery->where('cc_assurance_expired', '<', $today);
        } else {
            $ccTrailersQuery->whereBetween('cc_assurance_expired', [$today, $oneMonthAfter])
                ->orWhere('cc_assurance_expired', '<', $today);
        }

        // Order by tanggal expired paling awal
        $ccTrailersQuery->orderBy('cc_assurance_expired', 'asc');

        // Paginate dan proses data
        $ccTrailers = $ccTrailersQuery->paginate($perPage, ['plate_number', 'cc_assurance_expired', 'cc_assurance_number', 'insurance_type', 'id'])
            ->through(function ($trailer) use ($today, $oneMonthAfter) {
                $ccAssuranceExpiredDate = Carbon::parse($trailer->cc_assurance_expired);
                $trailer->cc_status = $ccAssuranceExpiredDate->between($today, $oneMonthAfter)
                    ? 'Hampir Habis'
                    : 'Habis';
                return $trailer;
            });

        $ccExpiredCount = Trailer::where('cc_assurance_expired', '<', $today)->count();
        $ccAlmostExpiredCount = Trailer::whereBetween('cc_assurance_expired', [$today, $oneMonthAfter])->count();

        // Return response JSON dengan metadata paginasi
        return response()->json([
            'data' => [
                'data' => $ccTrailers->values()->all(),
                'count' => [
                    'expired' => $ccExpiredCount,
                    'almost_expired' => $ccAlmostExpiredCount
                ],
            ],
            'meta' => [
                'success' => true,
                'message' => 'Success get CC Assurance status list',
                'pagination' => [
                    'total' => $ccTrailers->total(),
                    'count' => $ccTrailers->count(),
                    'per_page' => (int)$perPage,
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
