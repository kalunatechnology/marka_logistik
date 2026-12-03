<?php


namespace App\Services\Deliveries\Actived\Pool;

use App\Models\Delivery;
use App\Models\DeliveryPool;
use Illuminate\Support\Facades\Auth;

class PoolService
{
    public function getPoolByDeliveryId($id, $request)
    {
        $search = $request->search;
        $query = DeliveryPool::query();
        // search pools by naame
        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        $query->where('delivery_id', $id)->orderBy('order', 'asc');
        return $query->paginate(10);
    }

    public function create($delivery_id, $request)
    {
        $inputs = $request->only('location_pool_id', 'pool_type', 'order');
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $profile = $delivery->operation_profile ?? 'CAR_CARRIER';

        // validate pool_type
        switch ($inputs['pool_type']) {
            case 'keberangkatan':
                $deliveryPool = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'keberangkatan')->first();
                if ($deliveryPool) {
                    throw new \Exception('Pool keberangkatan sudah ada');
                }
                break;
            case 'loading':
                if ($profile === 'CAR_CARRIER') {
                    $deliveryPool = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'loading')->first();
                    if ($deliveryPool) {
                        throw new \Exception('Pool loading sudah ada');
                    }

                    $loadingDestination = $delivery->destinationLoading;
                    if ($loadingDestination && $loadingDestination->id != $inputs['location_pool_id']) {
                        throw new \Exception('Tujuan loading tidak sama dengan yang di daftarkan pada tujuan delivery');
                    }
                }
                break;
            case 'unloading':
                $deliveryPools = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'unloading')->get();
                $destinationUnloading = $delivery->destinationUnloading;
                $allowMultiDrop = $profile !== 'CAR_CARRIER' || ($destinationUnloading && $destinationUnloading->code === 'CTM');

                if (count($deliveryPools) > 0) {
                    if (!$allowMultiDrop) {
                        throw new \Exception("Tujuan unloading bukan tipe custom/multi-drop, hanya dapat satu");
                    }
                } else {
                    if (!$allowMultiDrop && $destinationUnloading && $destinationUnloading->id != $inputs['location_pool_id']) {
                        throw new \Exception('Tujuan unloading tidak sama dengan yang di daftarkan pada tujuan delivery');
                    }
                }
                break;
            case 'pulang':
                $deliveryPool = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'pulang')->first();
                if ($deliveryPool) {
                    throw new \Exception('Pool pulang sudah ada');
                }
                break;
            default:
        }


        // check order pool
        $order = DeliveryPool::where('delivery_id', $delivery_id)->where('order', $inputs['order'])->first();
        if ($order) {
            throw new \Exception('Urutan pada pool tersebut sudah terdaftar, ganti urutan pool!');
        }

        $pools = DeliveryPool::create([
            'delivery_id' => $delivery_id,
            'location_pool_id' => $inputs['location_pool_id'],
            'pool_type' => $inputs['pool_type'],
            'order' => $inputs['order'],
            'created_by' => Auth::user()->id,
        ]);

        return $pools;
    }

    public function update($delivery_id, $id, $request)
    {
        $inputs = $request->only('location_pool_id', 'pool_type', 'order');

        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $deliveryPool = DeliveryPool::find($id);
        if (!$deliveryPool) {
            throw new \Exception('Data not found');
        }

        switch ($inputs['pool_type']) {
            case 'keberangkatan':
                $pool = DeliveryPool::where('delivery_id', $deliveryPool->delivery_id)->where('pool_type', 'keberangkatan')->whereNotIn('id', [$id])->first();
                if ($pool) {
                    throw new \Exception('Pool keberangkatan sudah ada');
                }
                break;
            case 'loading':
                $pool = DeliveryPool::where('delivery_id', $deliveryPool->delivery_id)->where('pool_type', 'loading')->whereNotIn('id', [$id])->first();
                if ($pool) {
                    throw new \Exception('Pool loading sudah ada');
                }

                // check validate location pool if loading same with destination_loading
                $loadingDestination = $delivery->destinationLoading;
                if ($loadingDestination->id != $inputs['location_pool_id']) {
                    throw new \Exception('Tujuan loading tidak dapat diubah, berbeda dengan yang di daftarkan pada tujuan delivery');
                }

                break;
            case 'unloading':
                $deliveryPools = DeliveryPool::where('delivery_id', $deliveryPool->delivery_id)->where('pool_type', 'unloading')->whereNotIn('id', [$id])->first();

                // check destination unloading if Custom or not
                // if custom allow to add multiple unloading
                // if not custom only allow one unloading
                $destinationUnloading = $delivery->destinationUnloading;

                if ($deliveryPools) {
                    if ($destinationUnloading && $destinationUnloading->code !== 'CTM') {
                        throw new \Exception("Tujuan unloading bukan tipe custom, hanya dapat satu");
                    }
                } else {
                    if ($destinationUnloading && $destinationUnloading->code !== 'CTM' && $destinationUnloading->id != $inputs['location_pool_id']) {
                        throw new \Exception('Tujuan unloading tidak sama dengan yang di daftarkan pada tujuan delivery');
                    }
                }
                
                break;
            case 'pulang':
                $pool = DeliveryPool::where('delivery_id', $deliveryPool->delivery_id)->where('pool_type', 'pulang')->whereNotIn('id', [$id])->first();
                if ($pool) {
                    throw new \Exception('Pool pulang sudah ada');
                }
                break;
            default:
        }

        // check order pool
        $order = DeliveryPool::where('delivery_id', $delivery_id)->where('order', $inputs['order'])->whereNotIn('id', [$id])->first();
        if ($order) {
            throw new \Exception('Urutan pada pool tersebut sudah terdaftar, ganti urutan pool!');
        }

        $deliveryPool->update([
            'location_pool_id' => $inputs['location_pool_id'],
            'pool_type' => $inputs['pool_type'],
            'order' => $inputs['order'],
        ]);
    }

    public function delete($delivery_id, $id)
    {
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $deliveryPool = DeliveryPool::find($id);
        if (!$deliveryPool) {
            throw new \Exception('Data not found');
        }

        if ($deliveryPool->status_pool) {
            throw new \Exception('Delivery pool sudah di proses, tidak bisa dihapus!');
        }

        switch ($deliveryPool->pool_type) {
            case 'keberangkatan':
                throw new \Exception('Pool keberangkatan tidak bisa dihapus');
                break;
            case 'loading':
                $destinationLoading = $delivery->destinationLoading;
                if ($destinationLoading->id == $deliveryPool->location_pool_id) {
                    throw new \Exception('Pool loading tidak bisa dihapus, silahkan ubah pengaturan tujuan loading');
                }

                break;
            case 'unloading':
                $destinationUnloading = $delivery->destinationUnloading;

                if ($destinationUnloading->code !== 'CTM' && $destinationUnloading->id == $deliveryPool->location_pool_id) {
                    throw new \Exception('Pool unloading tidak bisa dihapus, silahkan ubah pengaturan tujuan unloading');
                }

                break;
            case 'pulang':
                throw new \Exception('Pool pulang tidak bisa dihapus');
                break;
            default:
                throw new \Exception('Invalid pool type');
        }

        $deliveryPool->delete();
        return $deliveryPool;
    }

    public function reorderPools($delivery_id, array $orderedPoolIds)
    {
        foreach ($orderedPoolIds as $index => $poolId) {
            DeliveryPool::where('delivery_id', $delivery_id)
                ->where('id', $poolId)
                ->update(['order' => $index + 1]);
        }
        return DeliveryPool::where('delivery_id', $delivery_id)->orderBy('order')->get();
    }

    public function checkInPool($delivery_pool_id, ?string $lat = null, ?string $lng = null, float $geofenceMeters = 500)
    {
        $pool = DeliveryPool::with('locationPool')->findOrFail($delivery_pool_id);
        $withinGeofence = null;

        if ($lat !== null && $lng !== null && $pool->locationPool?->latitude && $pool->locationPool?->longitude) {
            $distance = $this->haversineMeters(
                (float) $lat,
                (float) $lng,
                (float) $pool->locationPool->latitude,
                (float) $pool->locationPool->longitude
            );
            $withinGeofence = $distance <= $geofenceMeters;
        }

        $now = now();
        $pool->update([
            'stop_status' => 'arrived',
            'actual_arrival_at' => $pool->actual_arrival_at ?? $now,
            'checkin_latitude' => $lat,
            'checkin_longitude' => $lng,
            'is_within_geofence' => $withinGeofence,
        ]);

        \App\Services\Deliveries\TrackingEventService::record(
            $pool->delivery_id,
            'STOP_ARRIVED',
            'Tiba di ' . ($pool->locationPool?->name ?? 'Titik Rute'),
            $withinGeofence === false ? 'Check-in di luar radius geofence.' : 'Check-in lokasi berhasil.',
            $pool->id,
            null,
            $lat,
            $lng,
            ['is_within_geofence' => $withinGeofence]
        );

        return $pool->fresh();
    }

    public function checkOutPool($delivery_pool_id, ?string $lat = null, ?string $lng = null)
    {
        $pool = DeliveryPool::with('locationPool')->findOrFail($delivery_pool_id);
        $now = now();
        $pool->update([
            'stop_status' => 'completed',
            'status_pool' => true,
            'checked_date' => $pool->checked_date ?? $now,
            'actual_departure_at' => $now,
        ]);

        $nextPool = DeliveryPool::where('delivery_id', $pool->delivery_id)
            ->where('order', '>', $pool->order)
            ->orderBy('order')
            ->first();
        if ($nextPool && $nextPool->stop_status === 'pending') {
            $nextPool->update(['stop_status' => 'en_route']);
        }

        \App\Services\Deliveries\TrackingEventService::record(
            $pool->delivery_id,
            'STOP_DEPARTED',
            'Berangkat dari ' . ($pool->locationPool?->name ?? 'Titik Rute'),
            null,
            $pool->id,
            null,
            $lat,
            $lng
        );

        return $pool->fresh();
    }

    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
