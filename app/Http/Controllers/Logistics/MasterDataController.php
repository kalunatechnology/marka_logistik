<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends AdminBaseController
{
    public function pelanggan(Request $request): Response
    {
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        $query = DB::table('customers');
        if ($activeCompanyId) {
            $query->where('company_id', $activeCompanyId);
        }
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('customer_code', 'like', "%{$request->search}%")
                  ->orWhere('city', 'like', "%{$request->search}%");
            });
        }
        $customers = $query->orderBy('id', 'asc')->get();

        return Inertia::render('admin/data/pelanggan', [
            'title' => 'Master Pelanggan & Klien',
            'customers' => $customers,
            'filters' => $request->only(['search'])
        ]);
    }

    public function storePelanggan(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'contact_person' => 'required|string|max:100',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:100',
            'city' => 'required|string|max:100',
            'address' => 'required|string',
        ]);

        $code = 'CUST-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $validated['name']), 0, 3)) . '-' . rand(10, 99);
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId() ?? 1;

        DB::table('customers')->insert([
            'company_id' => $activeCompanyId,
            'customer_code' => $code,
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? '',
            'city' => $validated['city'],
            'address' => $validated['address'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Pelanggan baru berhasil ditambahkan.');
    }

    public function destroyPelanggan($id)
    {
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        $query = DB::table('customers')->where('id', $id);
        if ($activeCompanyId) {
            $query->where('company_id', $activeCompanyId);
        }
        $query->delete();
        return redirect()->back()->with('success', 'Pelanggan berhasil dihapus.');
    }

    public function muatan(Request $request): Response
    {
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        $query = DB::table('cargos');
        if ($activeCompanyId) {
            $query->where('company_id', $activeCompanyId);
        }
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('cargo_code', 'like', "%{$request->search}%")
                  ->orWhere('category', 'like', "%{$request->search}%");
            });
        }
        $cargos = $query->orderBy('id', 'asc')->get();

        return Inertia::render('admin/data/muatan', [
            'title' => 'Master Jenis Muatan',
            'cargos' => $cargos,
            'filters' => $request->only(['search'])
        ]);
    }

    public function storeMuatan(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|string|max:100',
            'handling_type' => 'required|string|max:150',
            'description' => 'nullable|string',
        ]);

        $code = 'CRG-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $validated['category']), 0, 3)) . '-' . rand(100, 999);
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId() ?? 1;

        DB::table('cargos')->insert([
            'company_id' => $activeCompanyId,
            'cargo_code' => $code,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'handling_type' => $validated['handling_type'],
            'description' => $validated['description'] ?? '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Jenis muatan berhasil ditambahkan.');
    }

    public function destroyMuatan($id)
    {
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        $query = DB::table('cargos')->where('id', $id);
        if ($activeCompanyId) {
            $query->where('company_id', $activeCompanyId);
        }
        $query->delete();
        return redirect()->back()->with('success', 'Jenis muatan berhasil dihapus.');
    }
}

