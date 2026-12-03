<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class DriverSeeder extends Seeder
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
            // Dummy request data
            $inputs = [
                'name' => 'John Doe',
                'email' => 'john.doe@example.com',
                'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16))),
                'phone_number' => '1234567890',
                'born_city' => 'City Name',
                'born_date' => '1980-01-01',
                'ktp_number' => '1234567890123456',
                'photo_ktp_path' => 'dummy/photo_ktp.jpg', // Dummy file path
                'address' => '123 Main St, City, Country',
                'profile_path' => 'dummy/profile.jpg', // Dummy file path
            ];

            $license = [
                'license_number' => 'ABC123456',
                'license_category' => 'A',
                'license_expires' => '2025-01-01',
                'license_file' => 'dummy/license.jpg', // Dummy file path
            ];

            // Create User
            $user = User::create($inputs)->fresh();

            // Assign role
            $user->assignRole('driver');

            // Create Driver
            Driver::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'license_number' => $license['license_number'],
                'license_category' => $license['license_category'],
                'license_expires' => $license['license_expires'],
                'license_file' => $license['license_file'],
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in DummyDataSeeder: ' . $e->getMessage());
            echo 'Error: ' . $e->getMessage();
        }
    }
}
