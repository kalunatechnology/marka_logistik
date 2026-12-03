<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\Trailer;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class DummySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create();
        // $fileService = new \App\Services\FileServices();

        for ($i = 0; $i < 20; $i++) {
            $user = User::create([
                'name' => $faker->name,
                'email' => $faker->unique()->safeEmail,
                'password' => Hash::make(env('SEED_DEFAULT_PASSWORD', \Illuminate\Support\Str::random(16))), // password default
                'phone_number' => $faker->phoneNumber,
                'born_city' => $faker->city,
                'born_date' => $faker->date('Y-m-d'),
                'ktp_number' => $faker->numerify('################'),
                'photo_ktp_path' => $faker->name,
                'address' => $faker->address,
                'profile_path' => $faker->name,
            ]);

            $user->assignRole('driver');

            Driver::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'license_number' => $faker->bothify('???#######'),
                'license_category' => 'A',
                'license_expires' => $faker->dateTimeBetween('-1 years', '+1 years')->format('Y-m-d'),
                'license_file' => $faker->name,
            ]);
        }

        for ($i = 0; $i < 20; $i++) {
            // Variasi tanggal expired
            $stnkExpired = $faker->dateTimeBetween('-1 years', '+1 years')->format('Y-m-d');
            $kirExpired = $faker->dateTimeBetween('-1 years', '+1 years')->format('Y-m-d');
            $bpkbExpired = $faker->dateTimeBetween('-1 years', '+1 years')->format('Y-m-d');
            $ccAssuranceExpired = $faker->dateTimeBetween('-1 years', '+1 years')->format('Y-m-d');

            Trailer::create([
                'name' => $faker->company,
                'plate_number' => strtoupper($faker->bothify('?? #### ??')),
                'type' => $faker->randomElement(['semi-trailer', 'tansya', 'triple-carrier', 'single-carrier']),
                'brand' => $faker->company,
                'model' => $faker->word,
                'year' => $faker->year,
                'chassis_number' => strtoupper($faker->bothify('??####??')),
                'engine_number' => strtoupper($faker->bothify('??####??')),
                'color' => $faker->safeColorName,
                'image' => $faker->lexify('image_??????.jpg'), // String acak

                // STNK
                'stnk_number' => $faker->numerify('STNK######'),
                'stnk_file' => $faker->lexify('stnk_file_??????.pdf'), // String acak
                'stnk_expired' => $stnkExpired,

                // KIR
                'kir_number' => $faker->numerify('KIR######'),
                'kir_file' => $faker->lexify('kir_file_??????.pdf'), // String acak
                'kir_expired' => $kirExpired,

                // BPKB
                'bpkb_number' => $faker->numerify('BPKB######'),
                'bpkb_file' => $faker->lexify('bpkb_file_??????.pdf'), // String acak
                'bpkb_expired' => $bpkbExpired,

                // CC
                'cc_assurance_number' => $faker->numerify('CCA######'),
                'cc_assurance_file' => $faker->lexify('cc_assurance_file_??????.pdf'), // String acak
                'cc_assurance_expired' => $ccAssuranceExpired,

                'is_active' => $faker->boolean,
                'is_working' => $faker->boolean,
            ]);
        }

        // Insert 10 example records
        foreach (range(1, 10) as $index) {
            DB::table('incident_reports')->insert([
                'delivery_id' => null,
                'trailer_id' => rand(1, 15),
                'created_by' => 1,
                'resolved_by' => null,
                'type' => $faker->randomElement(['general', 'medium', 'urgent']),
                'title' => $faker->sentence,
                'note' => $faker->paragraph,
                'status' => $faker->randomElement(['open', 'process', 'review', 'resolved', 'close']),
                'image_1_path' => null,
                'image_2_path' => null,
                'resolve_note' => null,
                'resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $types = ['semi-trailer', 'tansya', 'triple-carrier', 'single-carrier'];

        for ($i = 0; $i < 10; $i++) {
            DB::table('trailers')->insert([
                'name' => $faker->word,
                'plate_number' => strtoupper($faker->lexify('???-####')),
                'type' => $faker->randomElement($types),
                'brand' => $faker->word,
                'model' => $faker->word,
                'year' => $faker->year,
                'chassis_number' => $faker->uuid,
                'engine_number' => $faker->uuid,
                'color' => $faker->colorName,
                'image' => $faker->imageUrl,

                // STNK
                'stnk_number' => $faker->word,
                'stnk_file' => $faker->fileExtension,
                'stnk_expired' => $faker->date,

                // KIR
                'kir_number' => $faker->word,
                'kir_file' => $faker->fileExtension,
                'kir_expired' => $faker->date,

                // BPKB
                'bpkb_number' => $faker->word,
                'bpkb_file' => $faker->fileExtension,
                'bpkb_expired' => $faker->date,

                // CC
                'cc_assurance_number' => $faker->word,
                'cc_assurance_file' => $faker->fileExtension,
                'cc_assurance_expired' => $faker->date,

                'is_active' => $faker->boolean,
                'is_working' => false,
            ]);
        }
        $permission = Permission::all();
        $admin = User::find(1);
        $admin->syncPermissions($permission);
    }
}
