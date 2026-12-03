<?php

namespace Database\Seeders\Permissions;

class AuditPermissions
{
    public const DATA = [
        'group' => 'audit_trails',
        'sub_group' => [
            [
                'name' => 'admin_logs',
                'permission' => [
                    [
                        'name' => 'view_logs',
                        'label' => 'View Admin Logs',
                    ]
                ]
            ],
            [
                'name' => 'api_logs',
                'permission' => [
                    [
                        'name' => 'view_api_logs',
                        'label' => 'View Api Logs',
                    ]
                ]
            ]
        ]
    ];
}
