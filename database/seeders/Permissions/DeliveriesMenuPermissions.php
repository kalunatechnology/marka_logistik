<?php

namespace Database\Seeders\Permissions;

class DeliveriesMenuPermissions
{
    public const DATA = [
        'group' => 'deliveries',
        'sub_group' => [
            [
                'name' => 'delivery_assigned',
                'permission' => [
                    [
                        'name' => 'view_delivery_assigned',
                        'label' => 'View Delivery Assigned',
                    ]
                ]
            ],
            [
                'name' => 'delivery_on_the_way',
                'permission' => [
                    [
                        'name' => 'view_delivery_on_the_way',
                        'label' => 'View Delivery On The Way',
                    ]
                ]
            ],
            [
                'name' => 'delivery_completed',
                'permission' => [
                    [
                        'name' => 'view_delivery_completed',
                        'label' => 'View Delivery Completed',
                    ]
                ]
            ],
            [
                'name' => 'delivery_sjkb_loading',
                'permission' => [
                    [
                        'name' => 'view_delivery_sjkb_loading',
                        'label' => 'View Delivery List SJKB & Loading',
                    ]
                ]
            ],

        ]
    ];
}
