<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAdminCoordinatorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $admins = [
            [
                'name' => 'Prapto',
                'role' => 'admin planner'
            ],
            [
                'name' => 'Suroso',
                'role' => 'admin sq coordinator'
            ],
            [
                'name' => 'Misbah',
                'role' => 'admin sq coordinator'
            ],
            [
                'name' => 'Jarot',
                'role' => ['admin sq tenco', 'coordinator area unloading']
            ],
            [
                'name' => 'Candra',
                'role' => ['coordinator area unloading', 'admin on-road monitoring']
            ],
            [
                'name' => 'Bayu',
                'role' => 'coordinator area loading'
            ],
            [
                'name' => 'Alfin',
                'role' => 'coordinator area loading'
            ],
            [
                'name' => 'Zeadi',
                'role' => 'coordinator area loading'
            ],
            [
                'name' => 'Aan',
                'role' => 'coordinator area unloading'
            ],


        ];
        foreach ($admins as $admin) {

            $user = User::updateOrCreate(
                [
                    'name' => $admin['name'],
                    'email' => strtolower($admin['name']) . '@bsp.com',
                    'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16))),
                ],
                [
                    'name' => $admin['name'],
                    'email' => strtolower($admin['name']) . '@bsp.com',
                    'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16))),
                ]
            );

            $user->syncRoles($admin['role']);
        }
    }
}
