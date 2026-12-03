<?php

namespace Database\Seeders;

use App\Models\CcReadiness;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CCReadinessSeeder extends Seeder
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
            [
                'name' => 'repair_schedule',
                'field_name' => 'Repair Schedule',
                'code' => 'RPR'
            ],
            [
                'name' => 'maintenance_schedule',
                'field_name' => 'Maintenance Schedule',
                'code' => 'MTN'
            ],
            [
                'name' => 'certification_preparation',
                'field_name' => 'Certification Preparation',
                'code' => 'CRT'
            ],
        ];

        foreach ($data as $dt) {
            CcReadiness::updateOrCreate([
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
