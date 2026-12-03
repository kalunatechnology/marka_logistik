<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MarkaOperationalSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        // 1. Cars, Car Types, Car Colors
        if (DB::table('cars')->count() === 0) {
            $cars = [
                ['code' => 'TOY-AVZ', 'name' => 'Avanza', 'merk' => 'Toyota'],
                ['code' => 'TOY-INV', 'name' => 'Innova Zenix', 'merk' => 'Toyota'],
                ['code' => 'HON-BRV', 'name' => 'BR-V', 'merk' => 'Honda'],
                ['code' => 'MIT-XPD', 'name' => 'Xpander', 'merk' => 'Mitsubishi'],
                ['code' => 'DAI-TER', 'name' => 'Terios', 'merk' => 'Daihatsu'],
                ['code' => 'HYU-CRV', 'name' => 'Creta', 'merk' => 'Hyundai'],
            ];

            foreach ($cars as $c) {
                $carId = DB::table('cars')->insertGetId(array_merge($c, [
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));

                $typeId = DB::table('car_types')->insertGetId([
                    'car_id' => $carId,
                    'type' => 'MPV / SUV Standard',
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach (['Putih Mutiara', 'Hitam Metalik', 'Silver Metallic'] as $color) {
                    DB::table('car_colors')->insert([
                        'car_id' => $carId,
                        'car_type_id' => $typeId,
                        'color' => $color,
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // 2. Deliveries across statuses (assigned, actived, unloading, completed)
        $driverIds = DB::table('drivers')->pluck('id')->toArray();
        $trailerIds = DB::table('trailers')->pluck('id')->toArray();
        $poolIds = DB::table('location_pools')->pluck('id')->toArray();
        $adminId = DB::table('users')->value('id') ?? 1;

        if (DB::table('deliveries')->count() === 0 && count($driverIds) >= 2 && count($trailerIds) >= 2 && count($poolIds) >= 2) {
            $statuses = ['assigned', 'assigned', 'checked', 'on_the_way', 'on_the_way', 'on_the_way', 'completed', 'completed'];

            foreach ($statuses as $idx => $status) {
                $driverId = $driverIds[$idx % count($driverIds)];
                $assistId = $driverIds[($idx + 1) % count($driverIds)];
                $trailerId = $trailerIds[$idx % count($trailerIds)];
                $loadingPoolId = $poolIds[0];
                $unloadingPoolId = $poolIds[min($idx + 1, count($poolIds) - 1)];

                $driverCheckId = DB::table('delivery_driver_checks')->insertGetId([
                    'driver_id' => $driverId,
                    'is_assistant' => 0,
                    'temperature' => '36.5',
                    'alcohol' => 0,
                    'blood_pressure_sistolik' => '120',
                    'blood_pressure_diastolik' => '80',
                    'responsibility' => 'Siap Bertugas',
                    'status_health' => 1,
                    'uniform' => 1,
                    'glove' => 1,
                    'helm' => 1,
                    'shoes' => 1,
                    'status_apd' => 1,
                    'checked_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $assistCheckId = DB::table('delivery_driver_checks')->insertGetId([
                    'driver_id' => $assistId,
                    'is_assistant' => 1,
                    'temperature' => '36.4',
                    'alcohol' => 0,
                    'blood_pressure_sistolik' => '118',
                    'blood_pressure_diastolik' => '78',
                    'responsibility' => 'Siap Bertugas',
                    'status_health' => 1,
                    'uniform' => 1,
                    'glove' => 1,
                    'helm' => 1,
                    'shoes' => 1,
                    'status_apd' => 1,
                    'checked_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $logCheckId = DB::table('log_delivery_driver_checks')->insertGetId([
                    'driver_check_id' => $driverCheckId,
                    'assistant_driver_check_id' => $assistCheckId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $tripDate = $now->copy()->subDays(max(0, 5 - $idx));
                $deliveryId = DB::table('deliveries')->insertGetId([
                    'delivery_number' => 'MRK-' . $now->format('Ym') . '-' . str_pad($idx + 1, 4, '0', STR_PAD_LEFT),
                    'driver_id' => $driverId,
                    'assistant_driver_id' => $assistId,
                    'trailer_id' => $trailerId,
                    'log_delivery_driver_check_id' => $logCheckId,
                    'destionation_loading_id' => $loadingPoolId,
                    'estimation_to_loading' => $tripDate->copy()->addHours(2),
                    'destionation_unloading_id' => $unloadingPoolId,
                    'is_mutliple_unloading' => 0,
                    'delivery_date' => $tripDate,
                    'start_date' => in_array($status, ['checked', 'on_the_way', 'completed']) ? $tripDate->copy()->addHour() : null,
                    'end_date' => $status === 'completed' ? $tripDate->copy()->addDays(1) : null,
                    'status' => $status,
                    'created_by' => $adminId,
                    'created_at' => $tripDate,
                    'updated_at' => $now,
                ]);

                DB::table('delivery_pools')->insert([
                    [
                        'delivery_id' => $deliveryId,
                        'location_pool_id' => $loadingPoolId,
                        'created_by' => $adminId,
                        'pool_type' => 'loading',
                        'order' => 1,
                        'is_default' => 1,
                        'checked_date' => in_array($status, ['on_the_way', 'completed']) ? $tripDate : null,
                        'status_pool' => in_array($status, ['on_the_way', 'completed']) ? 1 : 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'delivery_id' => $deliveryId,
                        'location_pool_id' => $unloadingPoolId,
                        'created_by' => $adminId,
                        'pool_type' => 'unloading',
                        'order' => 2,
                        'is_default' => 0,
                        'checked_date' => $status === 'completed' ? $tripDate->copy()->addDays(1) : null,
                        'status_pool' => $status === 'completed' ? 1 : 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }
        }

        // 3. Daily CC Readiness & MP Readiness for today
        $ccStatuses = DB::table('cc_readinesses')->pluck('id')->toArray();
        if (DB::table('daily_cc_readinesses')->where('date', $today)->count() === 0 && count($ccStatuses) > 0) {
            foreach ($trailerIds as $i => $tId) {
                DB::table('daily_cc_readinesses')->insert([
                    'trailer_id' => $tId,
                    'cc_readiness_id' => $ccStatuses[$i % count($ccStatuses)],
                    'date' => $today,
                    'updated_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $mpStatuses = DB::table('mp_readinesses')->pluck('id')->toArray();
        if (DB::table('daily_mp_readinesses')->where('date', $today)->count() === 0 && count($mpStatuses) > 0) {
            foreach ($driverIds as $i => $dId) {
                DB::table('daily_mp_readinesses')->insert([
                    'driver_id' => $dId,
                    'mp_readiness_id' => $mpStatuses[$i % count($mpStatuses)],
                    'is_ready' => $i % 4 !== 3 ? 1 : 0,
                    'date' => $today,
                    'updated_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
