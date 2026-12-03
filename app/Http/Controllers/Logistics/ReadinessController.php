<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReadinessController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = DB::table('readiness_checks');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('check_no', 'like', "%{$request->search}%")
                  ->orWhere('nopol', 'like', "%{$request->search}%")
                  ->orWhere('driver_name', 'like', "%{$request->search}%")
                  ->orWhere('pool_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $checks = $query->orderBy('check_date', 'desc')->get();

        return Inertia::render('admin/readiness/index', [
            'title' => 'Readiness - Checklist Inspeksi Armada',
            'checks' => $checks,
            'stats' => [
                'total' => DB::table('readiness_checks')->count(),
                'pass' => DB::table('readiness_checks')->where('status', 'PASS')->count(),
                'warning' => DB::table('readiness_checks')->where('status', 'WARNING')->count(),
                'fail' => DB::table('readiness_checks')->where('status', 'FAIL')->count(),
            ],
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function status(Request $request): Response
    {
        $statusSummary = DB::table('mobils')
            ->select('armada_type', 'status', DB::raw('count(*) as count'))
            ->groupBy('armada_type', 'status')
            ->get();

        $allMobils = DB::table('mobils')->orderBy('status')->get();

        return Inertia::render('admin/readiness/status', [
            'title' => 'Status Kesiapan Unit Operasional',
            'summary' => $statusSummary,
            'mobils' => $allMobils
        ]);
    }
}

