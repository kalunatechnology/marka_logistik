<?php

namespace Database\Seeders\Permissions;

class RedinessPermissions
{
    public const DATA = [
        'group' => 'daily_cc_&_mp_readiness',
        'sub_group' => [
            [
                'name' => 'daily_cc_readiness',
                'permission' => [
                    [
                        'name' => 'view_daily_cc_readiness',
                        'label' => 'View Daily CC Readiness',
                    ]
                ]
            ],
            [
                'name' => 'daily_mp_readiness',
                'permission' => [
                    [
                        'name' => 'view_daily_mp_readiness',
                        'label' => 'View Daily MP Readiness',
                    ]
                ]
            ],

        ]
    ];
}
