<?php

namespace App\Actions\Options;

use App\Models\LocationPool;

class GetLocationPoolOptions
{
    public function handle($type_pool = [], $expandType = false)
    {
        $locationPools = LocationPool::where('is_active', true);

        if (!empty($type_pool)) {
            $lowerTypes = array_map('strtolower', $type_pool);
            $placeholders = implode(',', array_fill(0, count($lowerTypes), '?'));
            $locationPools->whereRaw("LOWER(pool_type) IN ({$placeholders})", $lowerTypes);
        }

        $locationPools = $locationPools->get();

        $data = [];
        foreach ($locationPools as $item) {
            if ($expandType) {
                $data[$item->id] = $item->name . ' - ' . $item->type_area;
            } else {
                $data[$item->id] = $item->name;
            }
        }

        return $data;
    }
}
