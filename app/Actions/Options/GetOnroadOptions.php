<?php

namespace App\Actions\Options;

use App\Models\Car;
use App\Models\Driver;
use App\Models\OnroadCallingStep;
use App\Models\Role;


class GetOnroadOptions
{
    public function handle()
    {
        $data = OnroadCallingStep::all()->pluck('name', 'id');

        return $data;
    }
}
