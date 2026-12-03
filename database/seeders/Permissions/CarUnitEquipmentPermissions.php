<?php

namespace Database\Seeders\Permissions;

class CarUnitEquipmentPermissions
{
    public const DATA  = [
        'group' => 'car_unit_equipment',
        'sub_group' => [
            [
                'name' => 'car_unit_equipment',
                'permission' => [
                    [
                        'name' => 'view_car_unit_equipment',
                        'label' => 'View Car Unit Equipment',
                    ]
                ]
            ]
        ]
    ];
}
