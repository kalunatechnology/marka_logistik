<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CheckpointController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = DB::table('checkpoints');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('code', 'like', "%{$request->search}%")
                  ->orWhere('city', 'like', "%{$request->search}%")
                  ->orWhere('province', 'like', "%{$request->search}%")
                  ->orWhere('type', 'like', "%{$request->search}%");
            });
        }

        $checkpoints = $query->orderBy('id', 'desc')->get();

        return Inertia::render('admin/checkpoint/index', [
            'title' => 'Data Lokasi Check Point',
            'checkpoints' => $checkpoints,
            'stats' => [
                'total' => $checkpoints->count(),
                'toll' => $checkpoints->where('type', 'Gerbang Tol')->count(),
                'rest_area' => $checkpoints->filter(fn($c) => str_contains($c->type, 'Rest Area'))->count(),
                'ferry' => $checkpoints->filter(fn($c) => str_contains($c->type, 'Pelabuhan'))->count(),
            ],
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
        ]);

        $code = $request->code;
        if (empty($code)) {
            $count = DB::table('checkpoints')->count() + 1;
            $cityTag = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $request->city) ?: 'CHK', 0, 3));
            $code = sprintf('CP-%s-%02d', $cityTag, $count);
        }

        DB::table('checkpoints')->insert([
            'code' => $code,
            'name' => $request->name,
            'type' => $request->type,
            'city' => $request->city,
            'province' => $request->province,
            'operating_hours' => $request->operating_hours ?? '24 Jam Nonstop',
            'pic_name' => $request->pic_name ?? 'Petugas Pos',
            'pic_phone' => $request->pic_phone ?? '-',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('checkpoint.index')->with('success', 'Check Point baru berhasil ditambahkan!');
    }

    public function destroy($id)
    {
        DB::table('checkpoints')->where('id', $id)->delete();
        return redirect()->route('checkpoint.index')->with('success', 'Check Point berhasil dihapus!');
    }
}
