<?php

namespace Database\Seeders;

use App\Models\OnroadCallingStep;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OnRoadCallingMasterSeeder extends Seeder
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
                "id" => 1,
                "name" => "Exit Pool (Semarang)",
            ],
            [
                "id" => 2,
                "name" => "Cek 1 (Pekalongan Tegal)",
            ],
            [
                "id" => 3,
                "name" => "Cek 2 (Tegal Palimanan)",
            ],
            [
                "id" => 4,
                "name" => "Loading Area",
            ],
            [
                "id" => 5,
                "name" => "Cek 3 (Palimanan Tegal)"
            ],
            [
                "id" => 6,
                "name" => "Cek 4 (Tegal Pekalongan)"
            ],
            [
                "id" => 7,
                "name" => "Cek 5 (Pekalongan Ungaran)"
            ],
            [
                "id" => 8,
                "name" => "Cek 6 (Ungaran - Tol Solo Kertosono)"
            ],
            [
                "id" => 9,
                "name" => "Cek 7 (Tol Solo Kertosono - Ngawi)"
            ],
            [
                "id" => 10,
                "name" => "Unloading Area"
            ],
            [
                "id" => 11,
                "name" => "Cek 8 (Ngawi - Tol Solo Kertosono)"
            ],
            [
                "id" => 12,
                "name" => "Cek 9 (Tol Solo Kertosono)"
            ],
            [
                "id" => 13,
                "name" => "Back To Pool"
            ],
        ];

        foreach ($data as $item) {
            // update or create
            OnroadCallingStep::updateOrCreate(
                ['id' => $item['id']],
                $item
            );
        }
    }
}
