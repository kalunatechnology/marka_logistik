<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $allPermissions = Permission::pluck('name')->toArray();

        $data = [
            [
                'name' => 'super admin',
                'is_default' => true,
                'permissions' => ['view_general_dashboard', 'view_systems_role_management', 'view_systems_user_management'],
            ],
            [
                'name' => 'company admin',
                'is_default' => true,
                'permissions' => $allPermissions,
            ],
            [
                'name' => 'admin planner',
                'is_default' => true,
                'permissions' => ['view_general_dashboard', 'manage_dedicated_dispatch'],
            ],
            [
                'name' => 'admin sq coordinator',
                'is_default' => true,
                'permissions' => ['view_general_dashboard'],
            ],
            [
                'name' => 'admin sq tenco',
                'is_default' => true,
                'permissions' => ['view_general_dashboard'],
            ],
            [
                'name' => 'admin on-road monitoring',
                'is_default' => true,
                'permissions' => ['view_general_dashboard', 'monitor_thermal_command_center'],
            ],
            [
                'name' => 'coordinator area loading',
                'is_default' => true,
                'permissions' => ['view_general_dashboard'],
            ],
            [
                'name' => 'coordinator area unloading',
                'is_default' => true,
                'permissions' => ['view_general_dashboard'],
            ],
            [
                'name' => 'cold chain qa officer',
                'is_default' => true,
                'permissions' => [
                    'view_general_dashboard',
                    'approve_capa_disposition',
                    'initiate_product_recall',
                    'publish_cold_audit',
                ],
            ],
            [
                'name' => 'cold storage operator',
                'is_default' => true,
                'permissions' => [
                    'view_general_dashboard',
                    'manage_cold_chambers',
                    'manage_fefo_stock',
                ],
            ],
            [
                'name' => 'dedicated fleet dispatcher',
                'is_default' => true,
                'permissions' => [
                    'view_general_dashboard',
                    'manage_dedicated_dispatch',
                    'manage_ev_fleet',
                    'verify_bast_custody',
                ],
            ],
            [
                'name' => 'finance ocr officer',
                'is_default' => true,
                'permissions' => [
                    'view_general_dashboard',
                    'verify_ocr_cashier',
                    'approve_ocr_ar',
                ],
            ],
            [
                'name' => 'Marka Logistik Superadmin',
                'is_default' => true,
                'permissions' => ['view_general_dashboard'],
            ],
            [
                'name' => 'user',
                'is_default' => true,
                'permissions' => [],
            ],
            [
                'name' => 'driver',
                'is_default' => true,
                'permissions' => [],
            ],
            [
                'name' => 'system',
                'is_default' => true,
                'permissions' => ['view_general_dashboard'],
            ],
        ];

        // Create role and assign permission to role idempotently
        foreach ($data as $value) {
            try {
                $role = Role::updateOrCreate([
                    'name' => $value['name'],
                ], [
                    'guard_name' => 'web',
                    'is_default' => $value['is_default'],
                ]);

                $validPerms = Permission::whereIn('name', $value['permissions'])->pluck('name')->toArray();
                $role->syncPermissions($validPerms);
            } catch (\Exception $exception) {
                $this->command?->info($exception->getMessage());
            }
        }
    }
}
