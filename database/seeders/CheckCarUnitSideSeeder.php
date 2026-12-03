<?php

namespace Database\Seeders;

use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use Illuminate\Database\Seeder;

class CheckCarUnitSideSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $checkSideCarUnit = [
            [
                'name' => 'Depan',
                'field_name' => 'front',
            ],
            [
                'name' => 'Atap',
                'field_name' => 'roof',
            ],
            [
                'name' => 'Kanan',
                'field_name' => 'right',
            ],
            [
                'name' => 'Kiri',
                'field_name' => 'left',
            ],
            [
                'name' => 'Belakang',
                'field_name' => 'back',
            ],
        ];

        foreach ($checkSideCarUnit as $checkSideCarUnit) {
            CheckSideCarUnit::updateOrCreate(
                [
                    'name' => $checkSideCarUnit['name'],
                    'field_name' => $checkSideCarUnit['field_name']
                ],
                $checkSideCarUnit
            );
        }

        $checkSideCarUnitIndication = [
            [
                'name' => 'Tidak Ada',
                'field_name' => 'no'
            ],
            [
                'name' => 'Kotor',
                'field_name' => 'dirty'
            ],
            [
                'name' => 'Scratch',
                'field_name' => 'scratch'
            ],
            [
                'name' => 'Chipping',
                'field_name' => 'chipping'
            ],
            [
                'name' => 'Dent',
                'field_name' => 'dent'
            ],
            [
                'name' => 'Stain',
                'field_name' => 'stain'
            ],
            [
                'name' => 'Bird Drop',
                'field_name' => 'bird_drop'
            ],
            [
                'name' => 'Insect',
                'field_name' => 'insect'
            ],
        ];

        foreach ($checkSideCarUnitIndication as $checkSideCarUnitIndication) {
            CheckSideCarUnitIndicator::updateOrCreate(
                [
                    'name' => $checkSideCarUnitIndication['name'],
                    'field_name' => $checkSideCarUnitIndication['field_name']
                ],
                $checkSideCarUnitIndication
            );
        }
    }
}
