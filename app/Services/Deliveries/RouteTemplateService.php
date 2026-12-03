<?php

namespace App\Services\Deliveries;

use App\Helpers\Deliveries\TemplateRouteDelivery;
use App\Models\RouteTemplate;

class RouteTemplateService
{
    public function getStopsForDelivery(?string $routeTemplateCode, ?int $routeTemplateId, int $destinationLoadingId): array
    {
        $template = null;
        if ($routeTemplateId) {
            $template = RouteTemplate::with('stops')->find($routeTemplateId);
        } elseif ($routeTemplateCode) {
            $template = RouteTemplate::with('stops')->where('code', $routeTemplateCode)->first();
        }

        if ($template && $template->stops->isNotEmpty()) {
            return $template->stops->map(function ($stop) use ($destinationLoadingId) {
                $locationPoolId = $stop->pool_type === 'loading' && !$stop->location_pool_id
                    ? $destinationLoadingId
                    : $stop->location_pool_id;

                return [
                    'location_pool_id' => $locationPoolId,
                    'pool_type' => $stop->pool_type,
                    'order' => $stop->sequence_order,
                    'is_default' => $stop->is_default,
                    'status_pool' => $stop->pool_type === 'keberangkatan',
                    'eta_offset_minutes' => $stop->eta_offset_minutes,
                ];
            })->filter(fn ($stop) => !is_null($stop['location_pool_id']))->values()->toArray();
        }

        $method = 'default';
        if ($routeTemplateCode === 'template1' || $routeTemplateCode === 'template2') {
            $method = $routeTemplateCode === 'template1' ? 'toRps' : 'toNgoro';
        }

        return TemplateRouteDelivery::$method($destinationLoadingId);
    }
}

