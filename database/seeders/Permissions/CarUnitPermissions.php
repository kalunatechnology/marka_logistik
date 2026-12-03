<?php

namespace Database\Seeders\Permissions;

class CarUnitPermissions
{
    public const DATA = [
        'group' => 'cars',
        'sub_group' => [
            [
                'name' => 'cars',
                'permission' => [
                    [
                        'name' => 'view_car',
                        'label' => 'View Car',
                    ]
                ]
            ],
            [
                'name' => 'car_type',
                'permission' => [
                    [
                        'name' => 'view_car_type',
                        'label' => 'View Car Type',
                    ]
                ]
            ],
            [
                'name' => 'car_color',
                'permission' => [
                    [
                        'name' => 'view_car_color',
                        'label' => 'View Car Color',
                    ]
                ]
            ]
        ]
    ];
}
