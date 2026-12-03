<?php

namespace App\Helpers\Deliveries;

class TemplateRouteDelivery
{
    static public function toRps($destination_loading_id)
    {
        $data = [
            [
                'location_pool_id' => 1,
                'pool_type' => 'keberangkatan',
                'order' => 1,
                'is_default' => true,
                'status_pool' => true
            ],
            [
                'location_pool_id' => 3, // rest area 1
                'pool_type' => 'pool',
                'order' => 2,
                'is_default' => true
            ],
            [
                'location_pool_id' => 4, // rest area 2
                'pool_type' => 'pool',
                'order' => 3,
                'is_default' => true
            ],
            [
                'location_pool_id' => $destination_loading_id, // Loading
                'pool_type' => 'loading',
                'order' => 4,
                'is_default' => true
            ],
            [
                'location_pool_id' => 8, // rest area 3
                'pool_type' => 'pool_after_loading',
                'order' => 5,
                'is_default' => true
            ],
            [
                'location_pool_id' => 9, // rest area 4
                'pool_type' => 'pool_after_loading',
                'order' => 6,
                'is_default' => true
            ],
            [
                'location_pool_id' => 11, // RPS
                'pool_type' => 'unloading',
                'order' => 7,
                'is_default' => true
            ],
            [
                'location_pool_id' => 2, // Garasi Pulang
                'pool_type' => 'pulang',
                'order' => 8,
                'is_default' => true
            ],
        ];

        return $data;
    }

    static public function toNgoro($destination_loading_id)
    {
        $data = [
            [
                'location_pool_id' => 1,
                'pool_type' => 'keberangkatan',
                'order' => 1,
                'is_default' => true,
                'status_pool' => true
            ],
            [
                'location_pool_id' => 3, // rest area 1
                'pool_type' => 'pool',
                'order' => 2,
                'is_default' => true
            ],
            [
                'location_pool_id' => 4, // rest area 2
                'pool_type' => 'pool',
                'order' => 3,
                'is_default' => true
            ],
            [
                'location_pool_id' => $destination_loading_id, // Loading
                'pool_type' => 'loading',
                'order' => 4,
                'is_default' => true
            ],
            [
                'location_pool_id' => 8, // rest area 3
                'pool_type' => 'pool_after_loading',
                'order' => 5,
                'is_default' => true
            ],
            [
                'location_pool_id' => 9, // rest area 4
                'pool_type' => 'pool_after_loading',
                'order' => 6,
                'is_default' => true
            ],
            [
                'location_pool_id' => 10, // rest area 5
                'pool_type' => 'pool_after_loading',
                'order' => 7,
                'is_default' => true
            ],
            [
                'location_pool_id' => 12, // NGORO
                'pool_type' => 'unloading',
                'order' => 8,
                'is_default' => true
            ],
            [
                'location_pool_id' => 13, // rest area 6
                'pool_type' => 'pool',
                'order' => 9,
                'is_default' => true
            ],
            [
                'location_pool_id' => 2, // Garasi Pulang
                'pool_type' => 'pulang',
                'order' => 10,
                'is_default' => true
            ],
        ];

        return $data;
    }

    static public function default($destination_loading_id)
    {
        $data = [
            [
                'location_pool_id' => 1,
                'pool_type' => 'keberangkatan',
                'order' => 1,
                'is_default' => true,
                'status_pool' => true
            ],
            [
                'location_pool_id' => 3, // rest area 1
                'pool_type' => 'pool',
                'order' => 2,
                'is_default' => true
            ],
            [
                'location_pool_id' => 4, // rest area 2
                'pool_type' => 'pool',
                'order' => 3,
                'is_default' => true
            ],
            [
                'location_pool_id' => $destination_loading_id, // Loading
                'pool_type' => 'loading',
                'order' => 4,
                'is_default' => true
            ],
        ];

        return $data;
    }
}
