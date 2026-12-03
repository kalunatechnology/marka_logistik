<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AbnormalController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = DB::table('abnormal_trips');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('incident_no', 'like', "%{$request->search}%")
                  ->orWhere('shipment_no', 'like', "%{$request->search}%")
                  ->orWhere('driver_name', 'like', "%{$request->search}%")
                  ->orWhere('nopol', 'like', "%{$request->search}%")
                  ->orWhere('incident_type', 'like', "%{$request->search}%")
                  ->orWhere('location', 'like', "%{$request->search}%");
            });
        }

        if ($request->severity) {
            $query->where('severity', $request->severity);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $incidents = $query->orderBy('reported_at', 'desc')->get();

        return Inertia::render('admin/abnormal/index', [
            'title' => 'Informasi Abnormal Perjalanan',
            'incidents' => $incidents,
            'stats' => [
                'total' => DB::table('abnormal_trips')->count(),
                'investigating' => DB::table('abnormal_trips')->where('status', 'Investigasi')->count(),
                'handling' => DB::table('abnormal_trips')->where('status', 'Tertangani')->count(),
                'resolved' => DB::table('abnormal_trips')->where('status', 'Selesai')->count(),
            ],
            'filters' => $request->only(['search', 'severity', 'status'])
        ]);
    }
}

