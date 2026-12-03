<?php

namespace Database\Seeders;

use App\Models\CarUnitEquipment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CarUnitEquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data =     [
            [
                'name' => 'Service Book',
                'field' => 'service_book',
                'status' => true
            ],
            [
                'name' => 'Owner Manual',
                'field' => 'owner_manual',
                'status' => true
            ],
            [
                'name' => 'Tool Set',
                'field' => 'tool_set',
                'status' => true
            ],
            [
                'name' => 'Remote Audio',
                'field' => 'remote_audio',
                'status' => true
            ],
            [
                'name' => 'Floor Mats',
                'field' => 'floor_mats',
                'status' => true
            ],
            [
                'name' => 'Spare Tire',
                'field' => 'spare_tire',
                'status' => true
            ]
        ];

        try {
            foreach ($data as $key => $value) {
                CarUnitEquipment::updateOrCreate(
                    [
                        'name' => $value['name'],
                        'field' => $value['field'],
                    ],
                    [
                        'status' => $value['status'],
                    ]
                );
            }
        } catch (\Exception $exception) {
            // Do something with the exception
        }
    }
}
