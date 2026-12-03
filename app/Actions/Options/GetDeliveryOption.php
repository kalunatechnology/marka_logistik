<?php

namespace App\Actions\Options;

use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Role;


class GetDeliveryOption
{
    public function handle()
    {
        $deliveries = Delivery::whereNull('log_delivery_driver_check_id')
            ->pluck('delivery_number', 'id');

        return $deliveries;
    }
}
