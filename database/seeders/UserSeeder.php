<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $super_admin = User::updateOrCreate(
            ['email' => 'internal@gmail.com'],
            [
                'name' => 'Super Admin',
                'email_verified_at' => now(),
                'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16)))
            ]
        );
        $super_admin->assignRole('super admin');

        // for ($i=0; $i < 10 ; $i++) {
        //     $user = User::updateOrCreate(
        //         ['email' => fake()->unique()->safeEmail()],
        //         [
        //             'name' => fake()->name(),
        //             'email_verified_at' => now(),
        //             'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16))),
        //             'remember_token' => Str::random(10),
        //         ]
        //     );

        //     $user->assignRole('user');
        // }

        $driver = User::updateOrCreate(
            ['email' => 'driver@gmail.com'],
            [
                'name' => 'Driver',
                'email_verified_at' => now(),
                'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16)))
            ]
        );
        $driver->assignRole('driver');

        Driver::updateOrCreate(
            ['user_id' => $driver->id],
            [
                'name' => 'Driver',
                'license_number' => 'B12345678',
                'license_category' => 'A',
                'license_expires' => '2023-12-12',
                'license_file' => 'driver_license.jpg',
            ]
        );
    }
}
