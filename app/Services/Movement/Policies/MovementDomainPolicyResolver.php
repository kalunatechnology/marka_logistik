<?php

namespace App\Services\Movement\Policies;

use App\Models\Company;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;

class MovementDomainPolicyResolver
{
    public function __construct(
        private ColdChainPolicy $coldChainPolicy,
        private WarehouseDistPolicy $warehouseDistPolicy,
        private ThreePlLogisticsPolicy $threePlLogisticsPolicy
    ) {}

    public function resolveForBlueprint(?string $blueprintCode): MovementDomainPolicyInterface
    {
        return match ($blueprintCode) {
            'APP_COLD_CHAIN_FOOD', 'COLD_CHAIN_FOOD' => $this->coldChainPolicy,
            'APP_WAREHOUSE_DIST', 'WAREHOUSE_DIST' => $this->warehouseDistPolicy,
            'APP_CORPORATE_ASSET', 'CORPORATE_ASSET' => $this->threePlLogisticsPolicy,
            default => $this->threePlLogisticsPolicy,
        };
    }

    public function resolveForOrder(MovementOrder $order): MovementDomainPolicyInterface
    {
        if ($order->domain_category) {
            return $this->resolveForBlueprint($order->domain_category);
        }

        $blueprintCode = $order->company_id
            ? Company::where('id', $order->company_id)->value('app_blueprint_code')
            : null;

        if ($order->profile?->requires_temperature_monitoring && $blueprintCode === 'APP_COLD_CHAIN_FOOD') {
            return $this->coldChainPolicy;
        }

        return $this->resolveForBlueprint($blueprintCode);
    }

    public function resolve(?MovementProfile $profile, ?int $companyId = null): MovementDomainPolicyInterface
    {
        $blueprintCode = $companyId ? Company::where('id', $companyId)->value('app_blueprint_code') : null;

        if ($blueprintCode) {
            return $this->resolveForBlueprint($blueprintCode);
        }

        if ($profile?->requires_temperature_monitoring) {
            return $this->coldChainPolicy;
        }

        return $this->threePlLogisticsPolicy;
    }
}
