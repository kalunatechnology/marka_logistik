<?php

namespace Database\Seeders\Permissions;

class DeliveryDetailPermissions
{
    public const DATA = [
        'group' => 'delivery_detail',
        'sub_group' => [
            [
                'name' => 'pool',
                'permission' => [
                    [
                        'name' => 'view_pool',
                        'label' => 'View Pool',
                    ]
                ]
            ],
            [
                'name' => 'driver_check_assigned',
                'permission' => [
                    [
                        'name' => 'view_driver_check_assigned',
                        'label' => 'View Driver Check Health & APD',
                    ]
                ]
            ],
            [
                'name' => 'trailer_check_pool_log',
                'permission' => [
                    [
                        'name' => 'view_trailer_check_pool_log',
                        'label' => 'View Trailer Check Pool Log',
                    ]
                ]
            ],
            [
                'name' => 'car_unit',
                'permission' => [
                    [
                        'name' => 'view_car_unit',
                        'label' => 'View Car Unit',
                    ]
                ]
            ],
            [
                'name' => 'wac_monitor',
                'permission' => [
                    [
                        'name' => 'view_wac_monitor',
                        'label' => 'View Delivery WAC Monitor',
                    ]
                ]
            ],
            [
                'name' => 'delivery_onroad_calling',
                'permission' => [
                    [
                        'name' => 'view_delivery_onroad_calling',
                        'label' => 'View Delivery OnRoad Calling',
                    ]
                ]
            ],
            [
                'name' => 'loading_trailer_check',
                'permission' => [
                    [
                        'name' => 'view_loading_trailer_check',
                        'label' => 'View Loading Trailer Check',
                    ]
                ]
            ],
            [
                'name' => 'loading_sop_check',
                'permission' => [
                    [
                        'name' => 'view_loading_sop_check',
                        'label' => 'View Loading SOP Check',
                    ]
                ]
            ],
            [
                'name' => 'loading',
                'permission' => [
                    [
                        'name' => 'view_loading',
                        'label' => 'View Loading',
                    ]
                ]
            ],
            [
                'name' => 'unloading_trailer_check',
                'permission' => [
                    [
                        'name' => 'view_unloading_trailer_check',
                        'label' => 'View Unloading Trailer Check',
                    ]
                ]
            ],
            [
                'name' => 'unloading_sop_check',
                'permission' => [
                    [
                        'name' => 'view_unloading_sop_check',
                        'label' => 'View Unloading SOP Check',
                    ]
                ]
            ],
            [
                'name' => 'unloading',
                'permission' => [
                    [
                        'name' => 'view_unloading',
                        'label' => 'View Unloading',
                    ]
                ]
            ],
            [
                'name' => 'kepulangan_trailer_check',
                'permission' => [
                    [
                        'name' => 'view_kepulangan_trailer_check',
                        'label' => 'View kepulangan Trailer Check',
                    ]
                ]
            ],
        ],
    ];
}
