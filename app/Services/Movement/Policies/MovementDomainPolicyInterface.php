<?php

namespace App\Services\Movement\Policies;

use App\Models\Movement\MovementCustodyLog;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;

interface MovementDomainPolicyInterface
{
    public function domainCategory(): string;

    public function validateOrderCreation(MovementProfile $profile, array $data): void;

    public function afterOrderCreated(MovementOrder $order, array $data): void;

    public function validateBeforeTransition(MovementOrder $order, string $targetStatus, array $context = []): void;

    public function afterCustodyHandoff(MovementOrder $order, MovementCustodyLog $log, array $data): void;
}
