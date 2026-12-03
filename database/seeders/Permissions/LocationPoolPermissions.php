<?php

namespace Database\Seeders\Permissions;

class LocationPoolPermissions
{
    public const DATA = [
        'group' => 'location_pool_management',
        'sub_group' => [
            [
                'name' => 'location_pool_management',
                'permission' => [
                    [
                        'name' => 'view_location_pool_management',
                        'label' => 'View Location Pool',
                    ]
                ]
            ]
        ]
    ];
}
