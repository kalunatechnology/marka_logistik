<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\CarColor;
use App\Models\CarType;
use App\Models\CarUnit;
use App\Models\Delivery;
use App\Models\DeliveryPool;
use App\Models\Driver;
use App\Models\Loading;
use App\Models\LoadingDetail;
use App\Models\LocationPool;
use App\Models\TrackingEvent;
use App\Models\Trailer;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActiveDeliveryDemoSeeder extends Seeder
{
    public function run()
    {
        $admin = User::first();
        $trailers = Trailer::all();
        $drivers = Driver::all();
        $pools = LocationPool::all();

        if ($trailers->isEmpty() || $drivers->isEmpty() || $pools->count() < 4) {
            return;
        }

        // Ensure key pools have valid Java coordinates for the map
        $coordsMap = [
            ['lat' => '-6.2088', 'lng' => '106.8456'], // Jakarta
            ['lat' => '-6.4180', 'lng' => '107.4600'], // Cikampek / Purwakarta
            ['lat' => '-6.7320', 'lng' => '108.5523'], // Cirebon
            ['lat' => '-6.9667', 'lng' => '110.4167'], // Semarang
            ['lat' => '-7.2575', 'lng' => '112.7521'], // Surabaya / Ngoro
        ];

        $selectedPools = $pools->take(5)->values();
        foreach ($selectedPools as $idx => $p) {
            if (empty($p->latitude) || empty($p->longitude)) {
                $p->update([
                    'latitude' => $coordsMap[$idx]['lat'],
                    'longitude' => $coordsMap[$idx]['lng'],
                ]);
            }
        }

        $origin = $pools->where('pool_type', 'keberangkatan')->first() ?? $selectedPools[0];
        $rest1 = $pools->where('pool_type', 'pool')->first() ?? $selectedPools[1];
        $loadingLoc = $pools->where('pool_type', 'loading')->first() ?? $selectedPools[2];
        $unloadingLoc = $pools->where('pool_type', 'unloading')->first() ?? $selectedPools[3];
        $returnLoc = $pools->where('pool_type', 'pulang')->first() ?? $selectedPools[0];

        foreach ([$origin, $rest1, $loadingLoc, $unloadingLoc, $returnLoc] as $i => $p) {
            if (empty($p->latitude) || empty($p->longitude)) {
                $c = $coordsMap[$i % count($coordsMap)];
                $p->update(['latitude' => $c['lat'], 'longitude' => $c['lng']]);
            }
        }

        $demos = [
            [
                'delivery_number' => 'MRK-OTW-0001',
                'status' => 'on_the_way',
                'operation_profile' => 'CAR_CARRIER',
                'operation_profile_code' => 'CAR_CARRIER',
                'trip_type' => 'round_trip',
                'trailer_id' => $trailers[0]->id,
                'driver_id' => $drivers[0]->id,
                'assistant_driver_id' => $drivers[1]->id ?? null,
                'completed_until' => 2, // first 2 stops completed, stop 3 active
            ],
            [
                'delivery_number' => 'MRK-OTW-0002',
                'status' => 'on_the_way',
                'operation_profile' => 'FTL_TRUCKING',
                'operation_profile_code' => 'FTL_TRUCKING',
                'trip_type' => 'one_way',
                'trailer_id' => ($trailers[1] ?? $trailers[0])->id,
                'driver_id' => ($drivers[2] ?? $drivers[0])->id,
                'assistant_driver_id' => null,
                'completed_until' => 1, // stop 1 completed, stop 2 active
            ],
            [
                'delivery_number' => 'MRK-CMP-0003',
                'status' => 'completed',
                'operation_profile' => 'CAR_CARRIER',
                'operation_profile_code' => 'CAR_CARRIER',
                'trip_type' => 'round_trip',
                'trailer_id' => ($trailers[2] ?? $trailers[0])->id,
                'driver_id' => ($drivers[3] ?? $drivers[0])->id,
                'assistant_driver_id' => ($drivers[4] ?? null)?->id,
                'completed_until' => 5,
            ],
        ];

        $car = Car::first();
        $carType = CarType::first();
        $carColor = CarColor::first();

        foreach ($demos as $demo) {
            $delivery = Delivery::updateOrCreate(
                ['delivery_number' => $demo['delivery_number']],
                [
                    'trailer_id' => $demo['trailer_id'],
                    'driver_id' => $demo['driver_id'],
                    'assistant_driver_id' => $demo['assistant_driver_id'],
                    'delivery_date' => now()->subHours(6)->format('Y-m-d H:i:s'),
                    'start_date' => now()->subHours(5)->format('Y-m-d H:i:s'),
                    'end_date' => $demo['status'] === 'completed' ? now()->subHour()->format('Y-m-d H:i:s') : null,
                    'destionation_loading_id' => $loadingLoc->id,
                    'estimation_to_loading' => now()->addHours(2)->format('Y-m-d H:i:s'),
                    'destionation_unloading_id' => $unloadingLoc->id,
                    'status' => $demo['status'],
                    'operation_profile' => $demo['operation_profile'],
                    'operation_profile_code' => $demo['operation_profile_code'],
                    'trip_type' => $demo['trip_type'],
                    'created_by' => $admin?->id ?? 1,
                ]
            );

            if ($demo['status'] === 'on_the_way') {
                Trailer::where('id', $demo['trailer_id'])->update(['is_working' => true, 'operational_status' => 'on_trip']);
                Driver::whereIn('id', array_filter([$demo['driver_id'], $demo['assistant_driver_id']]))->update(['is_active_work' => true]);
            }

            if ($delivery->deliveryPools()->count() === 0) {
                $routeStops = [
                    ['loc' => $origin, 'type' => 'keberangkatan'],
                    ['loc' => $rest1, 'type' => 'pool'],
                    ['loc' => $loadingLoc, 'type' => 'loading'],
                    ['loc' => $unloadingLoc, 'type' => 'unloading'],
                ];
                if ($demo['trip_type'] === 'round_trip') {
                    $routeStops[] = ['loc' => $returnLoc, 'type' => 'pulang'];
                }

                $createdPools = [];
                foreach ($routeStops as $idx => $stop) {
                    $order = $idx + 1;
                    $isDone = $order <= $demo['completed_until'];
                    $isTarget = $order === $demo['completed_until'] + 1;

                    $createdPools[] = DeliveryPool::create([
                        'delivery_id' => $delivery->id,
                        'location_pool_id' => $stop['loc']->id,
                        'pool_type' => $stop['type'],
                        'order' => $order,
                        'is_default' => true,
                        'status_pool' => $isDone,
                        'stop_status' => $isDone ? 'completed' : ($isTarget ? 'en_route' : 'pending'),
                        'checked_date' => $isDone ? now()->subHours(5 - $idx)->format('Y-m-d H:i:s') : null,
                        'actual_arrival_at' => $isDone ? now()->subHours(5 - $idx) : null,
                        'actual_departure_at' => $isDone ? now()->subHours(5 - $idx)->addMinutes(20) : null,
                        'checkin_latitude' => $stop['loc']->latitude,
                        'checkin_longitude' => $stop['loc']->longitude,
                        'is_within_geofence' => $isDone ? true : null,
                        'created_by' => $admin?->id ?? 1,
                    ]);
                }

                // Seed Tracking Events for Unified Timeline
                TrackingEvent::create([
                    'delivery_id' => $delivery->id,
                    'event_code' => 'TRIP_ASSIGNED',
                    'title' => 'Penugasan Pengiriman Dibuat',
                    'description' => 'Pengiriman ' . $delivery->delivery_number . ' dijadwalkan.',
                    'actor_id' => $admin?->id,
                    'occurred_at' => now()->subHours(6),
                ]);
                TrackingEvent::create([
                    'delivery_id' => $delivery->id,
                    'delivery_pool_id' => $createdPools[0]->id,
                    'event_code' => 'TRIP_DEPARTED',
                    'title' => 'Armada Berangkat (On The Way)',
                    'description' => 'Armada meninggalkan ' . $origin->name,
                    'actor_id' => $admin?->id,
                    'latitude' => $origin->latitude,
                    'longitude' => $origin->longitude,
                    'occurred_at' => now()->subHours(5),
                ]);
                if ($demo['completed_until'] >= 2) {
                    TrackingEvent::create([
                        'delivery_id' => $delivery->id,
                        'delivery_pool_id' => $createdPools[1]->id,
                        'event_code' => 'STOP_ARRIVED',
                        'title' => 'Tiba di ' . $rest1->name,
                        'description' => 'Check-in geofence berhasil dan melanjutkan perjalanan.',
                        'actor_id' => $admin?->id,
                        'latitude' => $rest1->latitude,
                        'longitude' => $rest1->longitude,
                        'occurred_at' => now()->subHours(3),
                    ]);
                }
                if ($demo['status'] === 'completed') {
                    TrackingEvent::create([
                        'delivery_id' => $delivery->id,
                        'event_code' => 'TRIP_COMPLETED',
                        'title' => 'Perjalanan Selesai',
                        'description' => 'Seluruh rangkaian pengiriman telah diselesaikan.',
                        'actor_id' => $admin?->id,
                        'occurred_at' => now()->subHour(),
                    ]);
                }
            }

            // Seed Loading + SJKB + CarUnit if missing
            if (!$delivery->loading && $car && $carType && $carColor) {
                $loading = Loading::create([
                    'delivery_id' => $delivery->id,
                    'loading_in' => now()->subHours(2),
                    'loading_out' => now()->subHours(1),
                    'pic_author' => $admin?->id ?? 1,
                ]);

                $unloadingPoolRow = $delivery->deliveryPools()->where('pool_type', 'unloading')->first();
                $detail = LoadingDetail::create([
                    'loading_id' => $loading->id,
                    'delivery_id' => $delivery->id,
                    'travel_letter_number' => 'SJKB-' . $delivery->delivery_number,
                    'destination_unloading_id' => $unloadingPoolRow?->id ?? $unloadingLoc->id,
                    'estimation_to_unloading' => now()->addHours(4)->format('Y-m-d H:i:s'),
                    'shipment_status' => $demo['status'] === 'completed' ? 'delivered' : 'in_transit',
                    'is_finished' => $demo['status'] === 'completed',
                ]);

                CarUnit::create([
                    'delivery_id' => $delivery->id,
                    'loading_detail_id' => $detail->id,
                    'car_id' => $car->id,
                    'car_type_id' => $carType->id,
                    'car_color_id' => $carColor->id,
                    'chassis_number' => 'MRKCHAS' . $delivery->id . '001',
                    'code' => now()->format('Ymd') . str_pad((string) $delivery->id, 4, '0', STR_PAD_LEFT),
                    'unit_position' => 1,
                    'is_unloaded' => $demo['status'] === 'completed',
                ]);
            }
        }
    }
}
