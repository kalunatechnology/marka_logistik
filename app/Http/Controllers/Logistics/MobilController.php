<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MobilController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = DB::table('mobils');
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('nopol', 'like', "%{$request->search}%")
                  ->orWhere('merk', 'like', "%{$request->search}%")
                  ->orWhere('armada_type', 'like', "%{$request->search}%")
                  ->orWhere('lokasi_pool', 'like', "%{$request->search}%");
            });
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        $mobils = $query->orderBy('id', 'desc')->get();

        return Inertia::render('admin/mobil/index', [
            'title' => 'Data Unit Mobil',
            'mobils' => $mobils,
            'stats' => [
                'total' => DB::table('mobils')->count(),
                'operating' => DB::table('mobils')->where('status', 'Beroperasi')->count(),
                'standby' => DB::table('mobils')->where('status', 'Standby di Pool')->count(),
                'maintenance' => DB::table('mobils')->where('status', 'Servis Rutin')->count(),
            ],
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nopol' => 'required|string|max:20',
            'armada_type' => 'required|string|max:50',
            'merk' => 'required|string|max:50',
            'tahun' => 'required|integer',
            'lokasi_pool' => 'required|string|max:100',
            'odometer_km' => 'nullable|integer',
            'status' => 'nullable|string|max:50',
            'stnk_valid_until' => 'nullable|date',
            'kir_valid_until' => 'nullable|date',
        ]);

        DB::table('mobils')->insert([
            'nopol' => strtoupper(trim($validated['nopol'])),
            'armada_type' => $validated['armada_type'],
            'merk' => $validated['merk'],
            'tahun' => $validated['tahun'],
            'odometer_km' => $validated['odometer_km'] ?? 0,
            'status' => $validated['status'] ?? 'Standby di Pool',
            'lokasi_pool' => $validated['lokasi_pool'],
            'stnk_valid_until' => $validated['stnk_valid_until'] ?? date('Y-m-d', strtotime('+1 year')),
            'kir_valid_until' => $validated['kir_valid_until'] ?? date('Y-m-d', strtotime('+6 months')),
            'last_service_date' => date('Y-m-d', strtotime('-1 month')),
            'next_service_date' => date('Y-m-d', strtotime('+2 months')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Unit mobil berhasil didaftarkan.');
    }

    public function destroy($id)
    {
        DB::table('mobils')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Unit mobil berhasil dihapus.');
    }

    public function servis(Request $request): Response
    {
        $mobils = DB::table('mobils')
            ->select('id', 'nopol', 'merk', 'odometer_km', 'last_service_date', 'next_service_date', 'status', 'lokasi_pool')
            ->orderBy('next_service_date', 'asc')
            ->get();

        return Inertia::render('admin/mobil/servis', [
            'title' => 'Jadwal & Riwayat Servis Mobil',
            'mobils' => $mobils
        ]);
    }
}

