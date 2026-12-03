<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PoolController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = DB::table('pools');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('code', 'like', "%{$request->search}%")
                  ->orWhere('city', 'like', "%{$request->search}%")
                  ->orWhere('pic_name', 'like', "%{$request->search}%");
            });
        }

        $pools = $query->orderBy('id', 'desc')->get();

        return Inertia::render('admin/pool/index', [
            'title' => 'Data Lokasi Pool & Hub',
            'pools' => $pools,
            'stats' => [
                'total_pools' => $pools->count(),
                'total_capacity' => $pools->sum('capacity_units'),
                'current_units' => $pools->sum('current_units'),
            ],
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'address' => 'required|string',
            'capacity_units' => 'required|numeric|min:1',
            'pic_name' => 'required|string|max:100',
            'pic_phone' => 'required|string|max:50',
        ]);

        $code = $request->code;
        if (empty($code)) {
            $count = DB::table('pools')->count() + 1;
            $cityTag = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $request->city) ?: 'HUB', 0, 3));
            $code = sprintf('POOL-%s-%02d', $cityTag, $count);
        }

        DB::table('pools')->insert([
            'code' => $code,
            'name' => $request->name,
            'city' => $request->city,
            'address' => $request->address,
            'capacity_units' => (int) $request->capacity_units,
            'current_units' => (int) ($request->current_units ?? 0),
            'pic_name' => $request->pic_name,
            'pic_phone' => $request->pic_phone,
            'coordinates' => $request->coordinates ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('pool.index')->with('success', 'Lokasi Pool baru berhasil ditambahkan!');
    }

    public function destroy($id)
    {
        DB::table('pools')->where('id', $id)->delete();
        return redirect()->route('pool.index')->with('success', 'Lokasi Pool berhasil dihapus!');
    }
}
