<?php

namespace Database\Seeders\Permissions;

class SettingSystemsPermissions
{
    public const DATA = [
        'group' => 'setting_systems',
        'sub_group' => [
            [
                'name' => 'role_management',
                'permission' => [
                    [
                        'name' => 'view_systems_role_management',
                        'label' => 'View Role Management',
                    ]
                ]
            ],
            [
                'name' => 'user_management',
                'permission' => [
                    [
                        'name' => 'view_systems_user_management',
                        'label' => 'View User Management',
                    ]
                ]
            ]
        ]
    ];
}
