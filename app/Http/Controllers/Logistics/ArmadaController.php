<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ArmadaController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = DB::table('armadas');
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('code', 'like', "%{$request->search}%")
                  ->orWhere('type', 'like', "%{$request->search}%");
            });
        }
        $armadas = $query->orderBy('id', 'desc')->get();
        $totalUnits = $armadas->sum('total_units');

        return Inertia::render('admin/armada/index', [
            'title' => 'Daftar Armada',
            'armadas' => $armadas,
            'summary' => [
                'total_types' => $armadas->count(),
                'total_units' => $totalUnits,
                'active_types' => $armadas->where('status', 'Aktif')->count(),
            ],
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string|max:50',
            'capacity_ton' => 'required|numeric',
            'total_units' => 'nullable|integer',
            'description' => 'nullable|string',
        ]);

        $code = 'ARM-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $request->type ?? 'TRK'), 0, 3)) . '-' . rand(10, 99);

        DB::table('armadas')->insert([
            'code' => $code,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'capacity_ton' => $validated['capacity_ton'],
            'total_units' => $validated['total_units'] ?? 0,
            'status' => 'Aktif',
            'description' => $validated['description'] ?? '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Armada baru berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        DB::table('armadas')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Armada berhasil dihapus.');
    }

    public function tipe(Request $request): Response
    {
        $types = DB::table('armadas')
            ->select('type', DB::raw('count(*) as variant_count'), DB::raw('sum(total_units) as total_units'), DB::raw('avg(capacity_ton) as avg_capacity'))
            ->groupBy('type')
            ->get();

        return Inertia::render('admin/armada/tipe', [
            'title' => 'Tipe & Spesifikasi Armada',
            'types' => $types
        ]);
    }
}

