<?php

namespace Database\Seeders\Permissions;

class OnroadCallingStepsPermissions
{
    public const DATA = [
        'group' => 'onroad_calling_steps',
        'sub_group' => [
            [
                'name' => 'onroad_calling_steps',
                'permission' => [
                    [
                        'name' => 'view_onroad_calling_steps',
                        'label' => 'View Onroad Monitoring Steps',
                    ]
                ]
            ]
        ]
    ];
}
