<?php

namespace App\Actions\Options;

use App\Models\Company;
use App\Models\Role;
use App\Services\Company\UserRoleCatalog;

class GetRoleOptions
{
    public function handle()
    {
        return Role::pluck('name', 'id');
    }

    public function userHandle(?Company $company = null)
    {
        $roles = $company
            ? UserRoleCatalog::allowedInCompanyRoleNames($company)
            : UserRoleCatalog::allInCompanyRoleNames();

        return Role::whereIn('name', $roles)->pluck('name', 'id');
    }

    public function beyondCompanyHandle()
    {
        return Role::whereIn('name', UserRoleCatalog::BEYOND_COMPANY_ROLES)->pluck('name', 'id');
    }

    public function adminHandle()
    {
        $adminRoles = [
            'company admin',
            'admin planner',
            'admin on-road monitoring',
            'admin sq coordinator',
            'admin sq tenco',
            'cold chain qa officer',
            'cold storage operator',
            'dedicated fleet dispatcher',
            'finance ocr officer',
        ];
        return Role::whereIn('name', $adminRoles)->pluck('name', 'id');
    }

    public function coordinatorHandle()
    {
        $coordinatorRoles = ['coordinator area loading', 'coordinator area unloading'];
        return Role::whereIn('name', $coordinatorRoles)->pluck('name', 'id');
    }
}
