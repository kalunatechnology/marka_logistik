<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = DB::table('drivers');
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('nip', 'like', "%{$request->search}%")
                  ->orWhere('assigned_truck', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }
        $drivers = $query->orderBy('id', 'desc')->get();

        return Inertia::render('admin/driver/index', [
            'title' => 'Data Driver & Pengemudi',
            'drivers' => $drivers,
            'stats' => [
                'total' => DB::table('drivers')->count(),
                'on_duty' => DB::table('drivers')->where('status', 'On Duty')->count(),
                'standby' => DB::table('drivers')->where('status', 'Siap Jalan')->count(),
                'off' => DB::table('drivers')->where('status', 'Istirahat')->count(),
            ],
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'sim_type' => 'required|string|max:50',
        ]);

        $nip = $request->nip;
        if (empty($nip)) {
            $count = DB::table('drivers')->count() + 1;
            $nip = sprintf('DRV-BSP-%03d', $count);
        }

        $noSim = $request->no_sim;
        if (empty($noSim)) {
            $noSim = 'SIM-' . rand(10000000, 99999999);
        }

        DB::table('drivers')->insert([
            'nip' => $nip,
            'name' => $request->name,
            'no_sim' => $noSim,
            'sim_type' => $request->sim_type,
            'phone' => $request->phone,
            'emergency_contact' => $request->emergency_contact ?? '-',
            'status' => $request->status ?? 'Siap Jalan',
            'assigned_truck' => $request->assigned_truck ?? null,
            'rating' => 5.0,
            'trips_completed' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('driver.index')->with('success', 'Driver baru berhasil didaftarkan!');
    }

    public function destroy($id)
    {
        DB::table('drivers')->where('id', $id)->delete();
        return redirect()->route('driver.index')->with('success', 'Driver berhasil dihapus!');
    }
}
