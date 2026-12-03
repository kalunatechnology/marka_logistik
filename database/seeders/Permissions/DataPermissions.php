<?php

namespace Database\Seeders\Permissions;

class DataPermissions
{
    public const DATA = [
        'group' => 'data_management',
        'sub_group' => [
            [
                'name' => 'data_apd_health',
                'permission' => [
                    [
                        'name' => 'view_data_apd_health',
                        'label' => 'View Data APD Health',
                    ]
                ]
            ],
            [
                'name' => 'data_failed_wac',
                'permission' => [
                    [
                        'name' => 'view_data_failed_wac',
                        'label' => 'View Data Failed WAC Trailer',
                    ]
                ]
            ],
            [
                'name' => 'data_wac_trailer',
                'permission' => [
                    [
                        'name' => 'view_data_wac_trailer',
                        'label' => 'View Data WAC Trailer',
                    ]
                ]
            ],
            [
                'name' => 'data_sop_trailer',
                'permission' => [
                    [
                        'name' => 'view_data_sop_trailer',
                        'label' => 'View Data SOP Loading & Unloading',
                    ]
                ]
            ],
        ]
    ];
}
