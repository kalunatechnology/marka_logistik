<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\AdminBaseController;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PengirimanController extends AdminBaseController
{
    public function index(Request $request): Response
    {
        $query = Shipment::query();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('resi', 'like', "%{$s}%")
                    ->orWhere('sender', 'like', "%{$s}%")
                    ->orWhere('receiver', 'like', "%{$s}%")
                    ->orWhere('origin', 'like', "%{$s}%")
                    ->orWhere('destination', 'like', "%{$s}%")
                    ->orWhere('driver', 'like', "%{$s}%")
                    ->orWhere('fleet', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'ALL') {
            $query->where('status', $request->status);
        }

        $shipments = $query->latest()->get();

        return Inertia::render('admin/pengiriman/index', [
            'title' => 'Daftar Pengiriman & Manifest',
            'shipmentsData' => $shipments,
            'filters' => $request->only(['search', 'status']),
            'stats' => [
                'total' => Shipment::count(),
                'in_transit' => Shipment::where('status', 'IN_TRANSIT')->count(),
                'delivered' => Shipment::where('status', 'DELIVERED')->count(),
                'sorting' => Shipment::where('status', 'SORTING')->count(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'sender' => 'required|string|max:255',
            'receiver' => 'required|string|max:255',
            'origin' => 'required|string|max:100',
            'destination' => 'required|string|max:100',
            'fleet' => 'required|string|max:100',
            'driver' => 'required|string|max:100',
            'weight_kg' => 'required|numeric|min:1',
        ]);

        $resi = $request->resi;
        if (empty($resi)) {
            $count = Shipment::count() + 1;
            $resi = sprintf('BSP-%s-%04d', date('Y'), $count);
        }

        $initialCheckpoints = [
            [
                'status' => 'SURAT JALAN DITERBITKAN',
                'location' => sprintf('Hub Logistik %s', $request->origin),
                'timestamp' => now()->format('d M Y - H:i') . ' WIB',
                'description' => sprintf('Muatan sebesar %s Kg telah diverifikasi dan siap dimuat.', number_format($request->weight_kg)),
                'isCompleted' => true,
                'isCurrent' => true
            ]
        ];

        $shipment = Shipment::create([
            'resi' => $resi,
            'sender' => $request->sender,
            'sender_address' => $request->sender_address ?? sprintf('Kawasan Industri %s', $request->origin),
            'sender_phone' => $request->sender_phone ?? '+62 21-8890-1122',
            'receiver' => $request->receiver,
            'receiver_address' => $request->receiver_address ?? sprintf('Pusat Distribusi %s', $request->destination),
            'receiver_phone' => $request->receiver_phone ?? '+62 21-7788-3344',
            'origin' => $request->origin,
            'destination' => $request->destination,
            'fleet' => $request->fleet,
            'fleet_plate' => $request->fleet_plate ?? 'B ' . rand(1000, 9999) . ' XYZ',
            'driver' => $request->driver,
            'driver_phone' => $request->driver_phone ?? '+62 812-' . rand(1000, 9999) . '-1122',
            'service_type' => $request->service_type ?? 'FTL Kargo Ekspedisi',
            'weight_kg' => $request->weight_kg,
            'status' => $request->status ?? 'LOADING',
            'status_label' => $request->status === 'IN_TRANSIT' ? 'Dalam Perjalanan' : ($request->status === 'DELIVERED' ? 'Terkirim' : 'Proses Muat'),
            'eta' => $request->eta ?? 'Besok, 18:00 WIB',
            'progress' => $request->status === 'IN_TRANSIT' ? 40 : ($request->status === 'DELIVERED' ? 100 : 15),
            'notes' => $request->notes ?? 'Muatan kargo baru diinput melalui portal BSP Track & MARKA Logistik.',
            'checkpoints' => $initialCheckpoints,
        ]);

        // Auto log to audits table
        DB::table('audits')->insert([
            'user_type' => 'App\Models\User',
            'user_id' => auth()->id() ?? 1,
            'event' => 'created',
            'auditable_type' => 'App\Models\Shipment',
            'auditable_id' => $shipment->id,
            'old_values' => json_encode([]),
            'new_values' => json_encode([
                'resi' => $shipment->resi,
                'sender' => $shipment->sender,
                'receiver' => $shipment->receiver,
                'origin' => $shipment->origin,
                'destination' => $shipment->destination,
                'driver' => $shipment->driver,
            ], JSON_PRETTY_PRINT),
            'url' => route('pengiriman.store'),
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'user_agent' => request()->userAgent() ?? 'Mozilla/5.0 MarkaPortal/2.0',
            'platform' => 'admin_dashboard',
            'status_code' => 201,
            'request' => json_encode($request->all(), JSON_PRETTY_PRINT),
            'response' => json_encode(['success' => true, 'resi' => $shipment->resi], JSON_PRETTY_PRINT),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('pengiriman.index')->with('success', 'Pengiriman baru berhasil dibuat!');
    }

    public function tracking(Request $request, $resi = null): Response
    {
        $searchResi = $resi ?: ($request->resi ?: $request->number);
        
        if ($searchResi) {
            $shipment = Shipment::where('resi', $searchResi)->first();
        } else {
            $shipment = Shipment::where('resi', 'BSP-2026-8901')->first() ?? Shipment::latest()->first();
        }

        $allResi = Shipment::select('resi', 'sender', 'destination', 'status', 'created_at')
            ->latest()
            ->take(30)
            ->get();

        return Inertia::render('admin/pengiriman/tracking', [
            'title' => 'Live Tracking & Manifest - ' . ($shipment->resi ?? 'Pelacakan'),
            'shipment' => $shipment,
            'allResi' => $allResi,
        ]);
    }

    public function addCheckpoint(Request $request, $resi)
    {
        $request->validate([
            'status' => 'required|string',
            'location' => 'required|string',
            'description' => 'required|string',
        ]);

        $shipment = Shipment::where('resi', $resi)->firstOrFail();

        $checkpoints = $shipment->checkpoints ?? [];
        if (!is_array($checkpoints)) {
            $checkpoints = json_decode($checkpoints, true) ?: [];
        }

        foreach ($checkpoints as &$cp) {
            $cp['isCurrent'] = false;
            $cp['isCompleted'] = true;
        }

        $newCp = [
            'status' => strtoupper($request->status),
            'location' => $request->location,
            'timestamp' => now()->format('d M Y - H:i') . ' WIB',
            'description' => $request->description,
            'isCompleted' => true,
            'isCurrent' => true,
        ];

        array_unshift($checkpoints, $newCp);

        $newProgress = min(100, ($shipment->progress ?? 50) + 20);
        $shipmentStatus = $shipment->status;
        if (stripos($request->status, 'terkirim') !== false || stripos($request->status, 'delivered') !== false) {
            $shipmentStatus = 'DELIVERED';
            $newProgress = 100;
        } elseif (stripos($request->status, 'perjalanan') !== false || stripos($request->status, 'transit') !== false) {
            $shipmentStatus = 'IN_TRANSIT';
        }

        $shipment->update([
            'checkpoints' => $checkpoints,
            'progress' => $newProgress,
            'status' => $shipmentStatus,
            'status_label' => $shipmentStatus === 'DELIVERED' ? 'Terkirim / Selesai' : 'Dalam Perjalanan'
        ]);

        // Auto log to audits table
        DB::table('audits')->insert([
            'user_type' => 'App\Models\User',
            'user_id' => auth()->id() ?? 1,
            'event' => 'updated',
            'auditable_type' => 'App\Models\Shipment',
            'auditable_id' => $shipment->id,
            'old_values' => json_encode(['progress' => $shipment->getOriginal('progress')]),
            'new_values' => json_encode([
                'checkpoint' => $request->location,
                'status' => $shipmentStatus,
                'progress' => $newProgress
            ], JSON_PRETTY_PRINT),
            'url' => route('pengiriman.checkpoint', $resi),
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'user_agent' => request()->userAgent() ?? 'Mozilla/5.0 MarkaPortal/2.0',
            'platform' => 'admin_dashboard',
            'status_code' => 200,
            'request' => json_encode($request->all(), JSON_PRETTY_PRINT),
            'response' => json_encode(['success' => true, 'updated_checkpoint' => $request->location], JSON_PRETTY_PRINT),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('pengiriman.tracking', ['resi' => $resi])->with('success', 'Checkpoint tracking berhasil diperbarui!');
    }
}
