<?php

namespace Database\Seeders;

use App\Models\LocationPool;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LocationPoolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            [
                'id' => 1,
                'name' => 'Keberangkatan',
                'code' => 'GARASI',
                'type_area' => 'Garasi',
                'pool_type' => 'keberangkatan',
                'latitude' => '-6.982796426526184',
                'longitude' => '110.33719545187546',
                'is_active' => true,
                'is_default' => true,
            ],
            [
                'id' => 2,
                'name' => 'Kepulangan',
                'code' => 'GARASI',
                'type_area' => 'Garasi',
                'pool_type' => 'pulang',
                'latitude' => '-6.982796426526184',
                'longitude' => '110.33719545187546',
                'is_active' => true,
                'is_default' => true,
            ],
            [
                'id' => 3,
                'name' => 'Rest Area 1',
                'type_area' => '360 B Batang',
                'pool_type' => 'pool',
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 4,
                'name' => 'Rest Area 2',
                'type_area' => '166 B Tol Cipali',
                'pool_type' => 'pool',
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 5,
                'name' => 'NVDC Sunter',
                'code' => 'STR',
                'type_area' => 'Loading',
                'pool_type' => 'loading',
                'latitude' => '-6.1375010530955345',
                'longitude' => '106.88360725282935',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 6,
                'name' => 'NVDC Karawang',
                'code' => 'KRW',
                'type_area' => 'Loading',
                'pool_type' => 'loading',
                'latitude' => '-6.357248154655853',
                'longitude' => '107.25420426346177',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 7,
                'name' => 'NVDC Cibitung',
                'code' => 'CBT',
                'type_area' => 'Loading',
                'pool_type' => 'loading',
                'latitude' => '-6.31391012408986',
                'longitude' => '107.08410839281045',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 8,
                'name' => 'Rest Area 3',
                'type_area' => '164 Tol Cipali',
                'pool_type' => 'pool_after_loading',
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 9,
                'name' => 'Rest Area 4',
                'type_area' => '378 A Gringsing',
                'pool_type' => 'pool_after_loading',
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 10,
                'name' => 'Rest Area 5',
                'type_area' => '575 A Ngawi',
                'pool_type' => 'pool_after_loading',
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 11,
                'name' => 'Relay Point Semarang (RPS)',
                'code' => 'RPS',
                'type_area' => 'Unloading',
                'pool_type' => 'Unloading',
                'latitude' => '-6.9718284822803565',
                'longitude' => '110.32752207583302',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 12,
                'name' => 'NVDC Ngoro Mojokerto',
                'code' => 'MJR',
                'type_area' => 'Unloading',
                'pool_type' => 'Unloading',
                'latitude' => '-7.572290763444057',
                'longitude' => '112.60037110546935',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 13,
                'name' => 'Rest Area 6',
                'type_area' => '575 B Ngawi',
                'pool_type' => 'pool',
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'id' => 14,
                'name' => 'Custom Multi Unloading',
                'code' => 'CTM',
                'type_area' => 'custom',
                'pool_type' => 'unloading',
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'is_default' => true,
            ],
        ];

        foreach ($data as $item) {
            // update or create
            LocationPool::updateOrCreate(
                [
                    'id' => $item['id']
                ],
                $item
            );
        }
    }
}
