<?php

namespace Database\Seeders;

use App\Models\MpReadiness;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MPReadinessSeeder extends Seeder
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
                'name' => 'used',
                'field_name' => 'Used',
                'code' => 'U'
            ],
            [
                'name' => 'not_ready',
                'field_name' => 'Not Working',
                'code' => 'X'
            ],
            //  [
            //     'name' => 'ready',
            //     'field_name' => 'Ready',
            //     'code' => 'O'
            // ],
            [
                'name' => 'izin_ada_keterangan',
                'field_name' => 'Izin / Ada Keterangan',
                'code' => 'IZ'
            ],
            [
                'name' => 'izin_mendadak',
                'field_name' => 'Izin Mendadak',
                'code' => 'IZD'
            ],
            [
                'name' => 'sakit',
                'field_name' => 'Sakit',
                'code' => 'SKT'
            ],
            [
                'name' => 'off_jadwal_penggantian',
                'field_name' => 'Off / Jadwal Penggantian',
                'code' => 'OFF'
            ],
            [
                'name' => 'tidak_ada_keterangan',
                'field_name' => 'Tidak Ada / Tanpa Keterangan',
                'code' => 'TA'
            ],
            [
                'name' => 'skorsing',
                'field_name' => 'Skorsing',
                'code' => 'SKR'
            ],
        ];
        foreach ($data as $dt) {
            MpReadiness::updateOrCreate([
                'code' => $dt['code'],
                'field_name' => $dt['field_name'],
            ], [
                'name' => $dt['name'],
                'field_name' => $dt['field_name'],
                'code' => $dt['code']
            ]);
        }
    }
}
