<?php

namespace Database\Seeders\Permissions;

class GeneralPermissions
{
    public const DATA = [
        'group' => 'general',
        'sub_group' => [
            [
                'name' => 'dashboard',
                'permission' => [
                    [
                        'name' => 'view_general_dashboard',
                        'label' => 'View Dashboard Overview',
                    ]
                ]
            ]
        ]
    ];
}
