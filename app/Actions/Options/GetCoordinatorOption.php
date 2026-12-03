<?php

namespace App\Actions\Options;

use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;

class GetCoordinatorOption
{
    public function handle()
    {
        $users = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['coordinator area loading', 'coordinator area unloading']);
        })->pluck('name', 'id');

        return $users;
    }
}
