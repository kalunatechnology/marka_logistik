<?php

namespace Database\Seeders\Permissions;

class DriversPermissions
{
    public const DATA = [
        'group' => 'drivers_management',
        'sub_group' => [
            [
                'name' => 'driver',
                'permission' => [
                    [
                        'name' => 'view_driver_management',
                        'label' => 'View Driver',
                    ]
                ]
            ]
        ]
    ];
}
