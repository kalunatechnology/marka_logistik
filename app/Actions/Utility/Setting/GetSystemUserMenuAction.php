<?php

namespace App\Actions\Utility\Setting;

use App\Helpers\Menu\Builder;
use App\Helpers\Menu\ModuleAccess;

class GetSystemUserMenuAction
{
    public function handle()
    {
        $menu = [
            [
                'text' => 'User Management',
                'url' => route('users.admin.index'),
                'header' => true
            ],
            [
                'text' => 'Admin ',
                'url' => route('users.admin.index'),
                'icon' =>  'VRole',
                'can' => 'view_systems_role_management'
            ],
            [
                'text' => 'Coordinator ',
                'url' => route('users.coordinator.index'),
                'icon' =>  'VRole',
                'can' => 'view_systems_role_management'
            ],


        ];

        $builderSidebar = new Builder([
            new ModuleAccess(),
        ]);

        return array_values($builderSidebar->transformItems($menu));
    }
}
