<?php

namespace App\Services\Deliveries\Profiles;

use App\Models\Delivery;
use App\Models\OperationProfile;

class OperationProfileResolver
{
    public function resolve(?string $code = null): ?OperationProfile
    {
        $profileCode = $code ?: 'CAR_CARRIER';
        return OperationProfile::where('code', $profileCode)->first()
            ?? OperationProfile::where('code', 'CAR_CARRIER')->first();
    }

    public function resolveForDelivery(Delivery $delivery): ?OperationProfile
    {
        return $this->resolve($delivery->operation_profile_code ?? $delivery->operation_profile ?? 'CAR_CARRIER');
    }
}

