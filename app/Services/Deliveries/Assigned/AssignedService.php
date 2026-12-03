<?php

namespace App\Services\Deliveries\Assigned;

use App\Events\PushNotificationEvent;
use App\Helpers\Deliveries\TemplateRouteDelivery;
use App\Models\Delivery;
use App\Models\DeliveryDriverCheck;
use App\Models\DeliveryPool;
use App\Models\DeliveryAssetLog;
use App\Models\Driver;
use App\Models\LocationPool;
use App\Models\LogDeliveryDriverCheck;
use App\Models\Trailer;
use App\Models\TrailerCheck;
use App\Services\Deliveries\RouteTemplateService;
use App\Services\Deliveries\TrackingEventService;
use App\Services\Firebase\FirebaseService;
use Illuminate\Support\Facades\Auth;

class AssignedService
{
    public function getData($request)
    {
        // $search = $request->search;

        $query = Delivery::assigned();

        // $query->when(request('search', false), function ($q) use ($search) {
        //     $q->where('name', 'like', '%' . $search . '%');
        // });

        return $query->paginate(10);
    }

    public function createData($request, $firebaseService)
    {
        $inputs = $request->only([
            'delivery_number',
            'trailer_id',
            'trailer_check_id',
            'driver_id',
            'assistant_driver_id',
            'delivery_date',
            'destionation_loading_id',
            'estimation_to_loading',
            'destionation_unloading_id',
            'is_custom_route',
            'custom_pool',
            'route_template',
            'route_template_id',
            'operation_profile',
            'operation_profile_code',
            'trip_type',
            'start_odometer_km',
        ]);

        // Support both direct trailers.id and legacy trailer_checks.id
        $trailerCheck = !empty($inputs['trailer_check_id'])
            ? TrailerCheck::with('trailer')->find($inputs['trailer_check_id'])
            : TrailerCheck::with('trailer')->find($inputs['trailer_id']);

        $trailer = Trailer::find($inputs['trailer_id']) ?? $trailerCheck?->trailer;
        if (is_null($trailer)) {
            throw new \Exception('Trailer not found');
        }

        if ($trailer->is_working) {
            throw new \Exception('Trailer is has been working');
        }

        // Validate the driver status is_active_work false
        $driver = Driver::find($inputs['driver_id']);
        if (is_null($driver)) {
            throw new \Exception('Driver not found');
        }

        if ($driver->is_active_work) {
            throw new \Exception('Driver is has been working');
        }

        // Assistant driver is optional
        $assistantDriver = null;
        if (!empty($inputs['assistant_driver_id'])) {
            $assistantDriver = Driver::find($inputs['assistant_driver_id']);
            if (is_null($assistantDriver)) {
                throw new \Exception('Assistant Driver not found');
            }
            if ($assistantDriver->is_active_work) {
                throw new \Exception('Assistant Driver is has been working');
            }
        }

        $resolvedCustomPools = [];
        if (!empty($inputs['is_custom_route'])) {
            foreach (($inputs['custom_pool'] ?? []) as $key => $pool) {
                $pool['location_pool_id'] = $this->resolveCustomLocationPool($pool, $key)->id;
                $resolvedCustomPools[] = $pool;
            }
        }

        $loadingId = $inputs['destionation_loading_id'] ?? null;
        if (!$loadingId && !empty($resolvedCustomPools)) {
            $loadingPoolItem = collect($resolvedCustomPools)->firstWhere('pool_type', 'loading')
                ?? collect($resolvedCustomPools)->first();
            $loadingId = $loadingPoolItem['location_pool_id'] ?? null;
        }

        $unloadingId = $inputs['destionation_unloading_id'] ?? null;
        if (!$unloadingId && !empty($resolvedCustomPools)) {
            $unloadingPoolItem = collect($resolvedCustomPools)->firstWhere('pool_type', 'unloading')
                ?? collect($resolvedCustomPools)->last();
            $unloadingId = $unloadingPoolItem['location_pool_id'] ?? null;
        }

        $destinationLoading = $loadingId ? LocationPool::find($loadingId) : null;
        if (is_null($destinationLoading)) {
            throw new \Exception('Destination Loading not found');
        }

        $destinationUnloading = $unloadingId ? LocationPool::find($unloadingId) : null;
        if (is_null($destinationUnloading)) {
            throw new \Exception('Destination Unloading not found');
        }

        /**
         * Generate Delivery Number
         * In this state not check delivery_number if custom from client (request), 
         * because already check in validation request
         */

        if (!$request->delivery_number) {
            $temp = "/$destinationLoading->code-$destinationUnloading->code/" . now()->format('Ymd');
            $inputs['delivery_number'] = str()->padLeft(rand(0, 999), 3, '0');

            do {
                $inputs['delivery_number']++;
            } while (Delivery::where('delivery_number', $inputs['delivery_number'] . $temp)->exists());

            $inputs['delivery_number'] = $inputs['delivery_number'] . $temp;
        }

        $profileCode = $inputs['operation_profile_code'] ?? ($inputs['operation_profile'] ?? 'CAR_CARRIER');

        $delivery = Delivery::create([
            'delivery_number' => $inputs['delivery_number'],
            'trailer_id' => $trailer->id,
            'driver_id' => $driver->id,
            'assistant_driver_id' => $assistantDriver?->id,
            'delivery_date' => $inputs['delivery_date'],
            'destionation_loading_id' => $destinationLoading->id,
            'estimation_to_loading' => $inputs['estimation_to_loading'],
            'destionation_unloading_id' => $destinationUnloading->id,
            'status' => 'assigned',
            'operation_profile' => $profileCode,
            'operation_profile_code' => $profileCode,
            'trip_type' => $inputs['trip_type'] ?? 'round_trip',
            'route_template_id' => $inputs['route_template_id'] ?? null,
            'start_odometer_km' => $inputs['start_odometer_km'] ?? $trailer->current_odometer_km,
            'created_by' => auth()->user()->id,
            'log_trailer_check_id' => $trailerCheck?->id
        ]);

        // Make Delivery Pool via RouteTemplateService or Custom Pool
        if (!$inputs['is_custom_route']) {
            $routeService = new RouteTemplateService();
            $routes = $routeService->getStopsForDelivery(
                $inputs['route_template'] ?? null,
                $inputs['route_template_id'] ?? null,
                $inputs['destionation_loading_id']
            );

            foreach ($routes as $route) {
                DeliveryPool::create([
                    'delivery_id' => $delivery->id,
                    'location_pool_id' => $route['location_pool_id'],
                    'pool_type' => $route['pool_type'],
                    'order' => $route['order'],
                    'is_default' => $route['is_default'],
                    'created_by' => auth()->user()->id,
                    'status_pool' => $route['status_pool'] ?? false,
                    'stop_status' => !empty($route['status_pool']) ? 'arrived' : 'pending',
                ]);
            }
        } else {
            $this->customPool(!empty($resolvedCustomPools) ? $resolvedCustomPools : ($inputs['custom_pool'] ?? []), $delivery->id);
        }

        DeliveryAssetLog::create([
            'delivery_id' => $delivery->id,
            'trailer_id' => $trailer->id,
            'driver_id' => $driver->id,
            'assistant_driver_id' => $assistantDriver?->id,
            'start_odometer_km' => $delivery->start_odometer_km,
            'assigned_at' => now(),
        ]);

        TrackingEventService::record(
            $delivery->id,
            'TRIP_ASSIGNED',
            'Penugasan Pengiriman Dibuat',
            'Pengiriman ' . $delivery->delivery_number . ' dijadwalkan untuk ' . $driver->name,
            null,
            null,
            null,
            null,
            ['operation_profile' => $delivery->operation_profile, 'trip_type' => $delivery->trip_type]
        );
        TrackingEventService::recordStatusHistory('Delivery', $delivery->id, null, 'assigned');

        /**
         * Create Notification for Driver and Assistant Driver with firebase
         */
        if ($driver->user?->fcm_token) {
            $firebaseService->pushNotification($driver->user->fcm_token, 'Hai ' . $driver->user->name . ' ada penugasan pengiriman', 'Anda telah dijadwalkan untuk pengiriman ' . $delivery->delivery_number);
        }

        if ($assistantDriver?->user?->fcm_token) {
            $firebaseService->pushNotification($assistantDriver->user->fcm_token, 'Hai ' . $assistantDriver->user->name . ' ada penugasan pengiriman', 'Anda telah dijadwalkan untuk pengiriman ' . $delivery->delivery_number);
        }

        // Update Trailer is_working to true
        $trailer->update([
            'is_working' => true,
            'operational_status' => 'assigned',
        ]);

        // Update Driver is_active_work to true
        $driver->update([
            'is_active_work' => true
        ]);

        // Update Assistant Driver is_active_work to true
        if ($assistantDriver) {
            $assistantDriver->update([
                'is_active_work' => true
            ]);
        }


        return $delivery;
    }


    public function updateData($id, $request, $firebaseService)
    {
        $delivery = Delivery::find($id);

        if (is_null($delivery)) {
            throw new \Exception('Delivery not found');
        }

        if ($delivery->status != 'assigned') {
            throw new \Exception('Pengiriman hanya dapat diubah pada status penugasan');
        }

        // if trailer is not same with before, change status old trailer to is_working false and change status new trailer to is_working true
        $trailerCheck = TrailerCheck::with('trailer')->find($request->trailer_id);
        if (is_null($trailerCheck)) {
            throw new \Exception('Trailer Check not found');
        }

        if ($delivery->trailer_id != $request->trailer_id) {
            $delivery->trailer->update([
                'is_working' => false
            ]);

            if ($trailerCheck->trailer->is_working) {
                throw new \Exception('Trailer is has been working');
            }

            $trailerCheck->trailer->update([
                'is_working' => true
            ]);
        }

        // current destinationLoading and destinationUnloading
        $destinationLoading = LocationPool::find($delivery->destionation_loading_id);
        $destinationUnloading = LocationPool::find($delivery->destionation_unloading_id);

        if ($delivery->destionation_loading_id != $request->destionation_loading_id) {
            $destinationLoading = LocationPool::find($request->destionation_loading_id);
            if (is_null($destinationLoading)) {
                throw new \Exception('Destination Loading not found');
            }

            $request->destination_loading_id = $destinationLoading->id;
        }

        if ($delivery->destionation_unloading_id != $request->destionation_unloading_id) {
            $destinationUnloading = LocationPool::find($request->destionation_unloading_id);
            if (is_null($destinationUnloading)) {
                throw new \Exception('Destination Unloading not found');
            }

            $request->destination_unloading_id = $destinationUnloading->id;
        }

        // if driver is not same with before, change status old driver to is_active_work false and change status new driver to is_active_work true
        if ($delivery->driver_id != $request->driver_id) {
            $new_driver = $this->updateDriverStatus($delivery->driver_id, $request->driver_id, 'Driver');

            if ($new_driver->user->fcm_token) {
                $firebaseService->pushNotification($new_driver->user->fcm_token, 'Hi ' . $new_driver->user->name . ' ada penugasan pengiriman', 'Anda telah dijadwalkan untuk pengiriman ' . $delivery->delivery_number);
            }

            $request->driver_id = $new_driver->id;
            // event(new PushNotificationEvent($new_driver->user->fcm_token, 'Pengiriman Baru', 'Anda telah dijadwalkan untuk pengiriman ' . $delivery->delivery_number));
        }

        // if assistant driver is not same with before, change status old assistant driver to is_active_work false and change status new assistant driver to is_active_work true
        if ($delivery->assistant_driver_id != $request->assistant_driver_id) {
            $new_assistant = $this->updateDriverStatus($delivery->assistant_driver_id, $request->assistant_driver_id, 'Assistant Driver');

            if ($new_assistant->user->fcm_token) {
                $firebaseService->pushNotification($new_assistant->user->fcm_token, 'Hi ' . $new_assistant->user->name . ' ada penugasan pengiriman', 'Anda telah dijadwalkan untuk pengiriman ' . $delivery->delivery_number);
            }

            $request->assistant_driver_id = $new_assistant->id;
            // event(new PushNotificationEvent($new_driver->user->fcm_token, 'Pengiriman Baru', 'Anda telah dijadwalkan untuk pengiriman ' . $delivery->delivery_number));
        }

        // if ($delivery->delivery_number != $request->delivery_number) {
        //     // check if destination loading and destination unloading change, then generate new delivery number
        //     $temp = "/$destinationLoading->code-$destinationUnloading->code/" . now()->format('Ymd');
        //     $request->delivery_number = str()->padLeft(rand(0, 999), 3, '0');

        //     do {
        //         $request->delivery_number++;
        //     } while (Delivery::where('delivery_number', $request->delivery_number . $temp)->exists());

        //     $request->delivery_number = $request->delivery_number . $temp;
        // }


        // Change the rute (execution before update data delivery)
        if ($delivery->destionation_loading_id != $request->destionation_loading_id || $delivery->destionation_unloading_id != $request->destionation_unloading_id) {

            $temp = "/$destinationLoading->code-$destinationUnloading->code/" . now()->format('Ymd');
            $request->delivery_number = str()->padLeft(rand(0, 999), 3, '0');

            do {
                $request->delivery_number++;
            } while (Delivery::where('delivery_number', $request->delivery_number . $temp)->exists());

            $request->delivery_number = $request->delivery_number . $temp;

            $delivery->deliveryPools()->delete();
            $method = 'default';
            if ($request->route_template === 'template1' || $request->route_template === 'template2') {
                $method = $request->route_template === 'template1' ? 'toRps' : 'toNgoro';
            }
            $routes = TemplateRouteDelivery::$method($request->destionation_loading_id);

            foreach ($routes as $route) {
                DeliveryPool::create([
                    'delivery_id' => $delivery->id,
                    'location_pool_id' => $route['location_pool_id'],
                    'pool_type' => $route['pool_type'],
                    'order' => $route['order'],
                    'is_default' => $route['is_default'],
                    'created_by' => auth()->user()->id,
                    'status_pool' => $route['status_pool'] ?? false,
                ]);
            }
        }

        $delivery->update([
            'delivery_number' => $request->delivery_number ?? '',
            'driver_id' => $request->driver_id ?? $delivery->driver_id,
            'assistant_driver_id' => $request->assistant_driver_id ?? $delivery->assistant_driver_id,
            'trailer_id' => $delivery->trailer_id != $trailerCheck->trailer_id ? $trailerCheck->trailer_id : $delivery->trailer_id,
            'delivery_date' => $request->delivery_date ?? $delivery->delivery_date,
            'destionation_loading_id' => $request->destionation_loading_id ?? $delivery->destionation_loading_id,
            'estimation_to_loading' => $request->estimation_to_loading ?? $delivery->estimation_to_loading,
            'destionation_unloading_id' => $request->destionation_unloading_id ?? $delivery->destionation_unloading_id,
           
            'status' => 'assigned',
        ]);

        return $delivery;
    }

    public function deleteData($id)
    {

        // Validate the delivery status is not on_the_way
        $delivery = Delivery::find($id);

        if (is_null($delivery)) {
            throw new \Exception('Delivery not found');
        }

        if ($delivery->status == 'on_the_way') {
            throw new \Exception('Delivery is on the way, cannot be deleted');
        }

        // change status trailer to is_working false
        $delivery->trailer->update([
            'is_working' => false
        ]);

        // change status driver to is_active_work false
        $delivery->driver->update([
            'is_active_work' => false
        ]);

        // change status assistant driver to is_active_work false
        if ($delivery->assistantDriver) {
            $delivery->assistantDriver->update([
                'is_active_work' => false
            ]);
        }

        $delivery->delete();

        return $delivery;
    }

    private function updateDriverStatus($currentDriverId, $newDriverId, $role)
    {
        if ($currentDriverId != $newDriverId) {
            $currentDriver = Driver::find($currentDriverId);
            if (!$currentDriver) {
                throw new \Exception("$role not found");
            }

            $newDriver = Driver::find($newDriverId);
            if (!$newDriver) {
                throw new \Exception("$role not found");
            }

            // Deactivate current driver
            if ($currentDriver) {
                $currentDriver->update([
                    'is_active_work' => false
                ]);
            }

            // Check if new driver is already working
            if ($newDriver->is_active_work) {
                throw new \Exception("$role is already working");
            }

            // Activate new driver
            $newDriver->update([
                'is_active_work' => true
            ]);


            return $newDriver;
        }

        return null;
    }

    private function resolveCustomLocationPool(array $pool, int $key): LocationPool
    {
        $locationPool = !empty($pool['location_pool_id']) ? LocationPool::find($pool['location_pool_id']) : null;
        if (!$locationPool && !empty($pool['latitude']) && !empty($pool['longitude'])) {
            $locationPool = LocationPool::create([
                'name' => $pool['name'] ?? ('Titik Rute #' . ($key + 1)),
                'code' => 'ADHOC-' . now()->format('His') . '-' . ($key + 1),
                'type_area' => 'luar',
                'pool_type' => $pool['pool_type'],
                'latitude' => (string) $pool['latitude'],
                'longitude' => (string) $pool['longitude'],
                'is_active' => true,
            ]);
        }
        if (!$locationPool) {
            throw new \Exception('Location pool not found');
        }

        return $locationPool;
    }

    private function customPool($datas, $delivery_id)
    {
        try {
            foreach ($datas as $key => $pool) {
                $locationPool = $this->resolveCustomLocationPool($pool, $key);

                DeliveryPool::create([
                    'delivery_id' => $delivery_id,
                    'location_pool_id' => $locationPool->id,
                    'pool_type' => $pool['pool_type'],
                    'order' => $key + 1,
                    'is_default' => $pool['pool_type'] === 'keberangkatan',
                    'status_pool' => false,
                    'created_by' => auth()->user()->id,
                ]);
            }
        } catch (\Exception $e) {
            throw new \Exception($e);
            return;
        }

        return true;
    }
}
