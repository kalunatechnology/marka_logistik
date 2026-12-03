<?php

namespace Database\Seeders\Permissions;

class UserManagementPermissions
{
    public const DATA =     [
        'group' => 'user_management_systems',
        'sub_group' => [
            [
                'name' => 'user_management_systems',
                'permission' => [
                    [
                        'name' => 'view_user_management_systems',
                        'label' => 'View User Management Systems',
                    ]
                ]
            ],

        ]
    ];
}
