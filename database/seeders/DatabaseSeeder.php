<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\TrailerQuestionChoice;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            PermissionSeeder::class,

            // URGENT FOR MASTER DATA
            TrailerQuestionSeeder::class,
            CarUnitEquipmentSeeder::class,
            LocationPoolSeeder::class,
            OnRoadCallingMasterSeeder::class,
            RoleSeeder::class,
            CCReadinessSeeder::class,
            MPReadinessSeeder::class,
            CheckCarUnitSideSeeder::class,
            CheckSopSeeder::class,



            // Master Data & Operational Seeders
            UserSeeder::class,
            UserAdminCoordinatorSeeder::class,
            DummySeeder::class,
        ]);

        // Ensure Marka Logistik Super Admin exists with known local dev password
        $super_admin = User::updateOrCreate(
            ['email' => 'superadmin@marka.com'],
            [
                'name' => 'Super Admin Marka',
                'email_verified_at' => now(),
                'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', 'password'))
            ]
        );
        $super_admin->assignRole('super admin');

        $internal_admin = User::updateOrCreate(
            ['email' => 'internal@gmail.com'],
            [
                'name' => 'Super Admin',
                'email_verified_at' => now(),
                'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', 'password'))
            ]
        );
        $internal_admin->assignRole('super admin');
    }
}
