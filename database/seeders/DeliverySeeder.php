<?php

namespace Database\Seeders;

use App\Models\Delivery;
use App\Models\DeliveryDriverCheck;
use App\Models\LogDeliveryDriverCheck;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeliverySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::beginTransaction();

        try {
            // Membuat assistant driver check
            $assistantDriverCheck = DeliveryDriverCheck::create([
                'driver_id' => 1,
                'is_assistant' => true,
                'temperature' => 'temperature',
                'alcohol' => 'alcohol',
                'blood_pressure' => 'blood_pressure',
                'uniform' => true,
                'glove' => true,
                'helm' => true,
                'shoes' => true,
                'status_health' => 'normal',
                'status' => 'pass',
                'checked_by' => 1
            ]);

            // Membuat driver check
            $driverCheck = DeliveryDriverCheck::create([
                'driver_id' => 1,
                'is_assistant' => false,
                'temperature' => 'temperature',
                'alcohol' => 'alcohol',
                'blood_pressure' => 'blood_pressure',
                'uniform' => true,
                'glove' => true,
                'helm' => true,
                'shoes' => true,
                'status_health' => 'normal',
                'status' => 'pass',
                'checked_by' => 1
            ]);

            // Membuat log
            $log = LogDeliveryDriverCheck::create([
                'driver_check_id' => $driverCheck->id,
                'assistant_driver_check_id' => $assistantDriverCheck->id
            ]);

            // Membuat delivery
            Delivery::create([
                'delivery_number' => 'delivery_number',
                'driver_id' => 1,
                'assistant_driver_id' => 1,
                'trailer_id' => 1,
                'log_delivery_driver_check_id' => $log->id,
                'status' => 'assigned',
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in DeliveryDriverCheckSeeder: ' . $e->getMessage());
            echo 'Error: ' . $e->getMessage();
        }
    }
}
