<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // User for logging debug
        $user = User::updateOrCreate(
            ['email' => 'orgil@lolo.com'],
            [
                'name' => 'Uraguytramin Uska',
                'email_verified_at' => now(),
                'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16)))
            ]
        );
        $user->assignRole('system');
    }
}
