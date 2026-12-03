<?php

namespace Database\Seeders\Permissions;

class TrailerPermissions
{
    public const DATA = [
        'group' => 'trailers',
        'sub_group' => [
            [
                'name' => 'trailer',
                'permission' => [
                    [
                        'name' => 'view_trailer',
                        'label' => 'View Trailer',
                    ]
                ]
            ],
            [
                'name' => 'trailer_checks',
                'permission' => [
                    [
                        'name' => 'view_trailer_checks',
                        'label' => 'View Trailer Checks',
                    ]
                ]
            ]
        ]
    ];
}
