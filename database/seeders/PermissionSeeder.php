<?php

namespace Database\Seeders;

use Database\Seeders\Permissions\AuditPermissions;
use Database\Seeders\Permissions\CarUnitEquipmentPermissions;
use Database\Seeders\Permissions\CarUnitPermissions;
use Database\Seeders\Permissions\DataPermissions;
use Database\Seeders\Permissions\DeliveriesMenuPermissions;
use Database\Seeders\Permissions\DeliveryDetailPermissions;
use Database\Seeders\Permissions\DriversPermissions;
use Database\Seeders\Permissions\GeneralPermissions;
use Database\Seeders\Permissions\IncidentReportPermissions;
use Database\Seeders\Permissions\LocationPoolPermissions;
use Database\Seeders\Permissions\MovementUseCasePermissions;
use Database\Seeders\Permissions\OnroadCallingStepsPermissions;
use Database\Seeders\Permissions\RedinessPermissions;
use Database\Seeders\Permissions\SettingSystemsPermissions;
use Database\Seeders\Permissions\TrailerPermissions;
use Database\Seeders\Permissions\TrailerQuestionsPermissions;
use Database\Seeders\Permissions\UserManagementPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            GeneralPermissions::DATA,
            AuditPermissions::DATA,
            CarUnitPermissions::DATA,
            TrailerPermissions::DATA,
            DataPermissions::DATA,
            DeliveriesMenuPermissions::DATA,
            RedinessPermissions::DATA,
            DriversPermissions::DATA,
            UserManagementPermissions::DATA,
            IncidentReportPermissions::DATA,
            OnroadCallingStepsPermissions::DATA,
            LocationPoolPermissions::DATA,
            SettingSystemsPermissions::DATA,
            DeliveryDetailPermissions::DATA,
            CarUnitEquipmentPermissions::DATA,
            TrailerQuestionsPermissions::DATA,
            MovementUseCasePermissions::DATA,
        ];

        // Create permissions
        try {
            $newPermission = [];
            foreach ($permissions as $group) {
                foreach ($group['sub_group'] as $sub_group) {
                    foreach ($sub_group['permission'] as $permission) {
                        // Create a new one with current id
                        Permission::updateOrCreate([
                            'name' => $permission['name']
                        ], [
                            'name' => $permission["name"],
                            'label' => $permission["label"],
                            'guard_name' => 'web',
                            'group' => $group['group'],
                            'sub_group' => $sub_group['name']
                        ]);

                        array_push($newPermission, $permission['name']);
                    }
                }
            }
            // Get All Permission From database and get the difference then delete it
            $permissionsDb = Permission::get()->pluck('name');
            $diff = array_diff($permissionsDb->toArray(), $newPermission);

            $permissionReadyToDelete = Permission::whereIn('name', array_values($diff))->delete();
        } catch (\Exception $exception) {
            // Do something with the exception
        }
    }
}
