<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\Movement\CompanyAppBlueprint;
use App\Models\Role;

class UserRoleCatalog
{
    public const BEYOND_COMPANY_ROLES = [
        'super admin',
    ];

    public const LEGACY_BEYOND_COMPANY_ROLES = [
        'super admin',
        'Marka Logistik Superadmin',
        'BSP Superadmin',
    ];

    public const COMPANY_ADMIN_ROLE = 'company admin';

    public const GENERAL_IN_COMPANY_ROLES = [
        'company admin',
        'admin planner',
        'admin on-road monitoring',
        'driver',
        'user',
    ];

    public const CAR_CARRIER_EXTRA_ROLES = [
        'admin sq coordinator',
        'admin sq tenco',
        'coordinator area loading',
        'coordinator area unloading',
    ];

    public const COLD_CHAIN_EXTRA_ROLES = [
        'cold chain qa officer',
        'cold storage operator',
    ];

    public const CORPORATE_ASSET_EXTRA_ROLES = [
        'dedicated fleet dispatcher',
        'finance ocr officer',
    ];

    public static function beyondCompanyRoleNames(): array
    {
        return Role::whereIn('name', self::BEYOND_COMPANY_ROLES)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();
    }

    public static function usesLegacyCarCarrierRoles(?Company $company): bool
    {
        if (!$company) {
            return false;
        }

        $code = $company->app_blueprint_code ?: 'APP_3PL_UNIVERSAL';

        return (bool) CompanyAppBlueprint::where('code', $code)
            ->value('uses_legacy_car_carrier_ui');
    }

    public static function allowedInCompanyRoleNames(?Company $company = null): array
    {
        $allowed = self::GENERAL_IN_COMPANY_ROLES;
        if ($company?->app_blueprint_code === 'APP_COLD_CHAIN_FOOD') {
            $allowed = array_merge($allowed, self::COLD_CHAIN_EXTRA_ROLES);
        }
        if ($company?->app_blueprint_code === 'APP_CORPORATE_ASSET') {
            $allowed = array_merge($allowed, self::CORPORATE_ASSET_EXTRA_ROLES);
        }
        if (self::usesLegacyCarCarrierRoles($company)) {
            $allowed = array_merge($allowed, self::CAR_CARRIER_EXTRA_ROLES);
        }

        $existing = Role::whereIn('name', $allowed)
            ->whereNotIn('name', array_merge(self::LEGACY_BEYOND_COMPANY_ROLES, ['system']))
            ->pluck('name')
            ->all();

        // Keep deterministic order: general roles first, then extra roles
        $ordered = [];
        foreach ($allowed as $roleName) {
            if (in_array($roleName, $existing, true)) {
                $ordered[] = $roleName;
            }
        }

        return $ordered;
    }

    public static function allInCompanyRoleNames(): array
    {
        $all = array_merge(
            self::GENERAL_IN_COMPANY_ROLES,
            self::COLD_CHAIN_EXTRA_ROLES,
            self::CORPORATE_ASSET_EXTRA_ROLES,
            self::CAR_CARRIER_EXTRA_ROLES
        );

        return Role::whereIn('name', $all)
            ->whereNotIn('name', array_merge(self::LEGACY_BEYOND_COMPANY_ROLES, ['system']))
            ->pluck('name')
            ->values()
            ->all();
    }

    public static function sanitizeInCompanyRoles(array $requestedRoles, ?Company $company = null): array
    {
        $allowed = self::allowedInCompanyRoleNames($company);

        return array_values(array_intersect($requestedRoles, $allowed));
    }

    public static function roleLabels(): array
    {
        return [
            'super admin' => 'Super Admin (Beyond Company)',
            'Marka Logistik Superadmin' => 'Super Admin Platform (Legacy)',
            'company admin' => 'Company Admin (Admin Utama PT)',
            'admin planner' => 'Operations / Movement Planner',
            'admin on-road monitoring' => 'Live Monitoring & Control Tower',
            'driver' => 'Driver / Kurir Lapangan',
            'user' => 'Staff / Viewer',
            'admin sq coordinator' => 'SQ Coordinator (Car Carrier)',
            'admin sq tenco' => 'SQ Tenco (Car Carrier)',
            'coordinator area loading' => 'Coordinator Area Loading',
            'coordinator area unloading' => 'Coordinator Area Unloading',
            'cold chain qa officer' => 'QA / QC & CAPA Officer (Cold Chain)',
            'cold storage operator' => 'Cold Storage & FEFO Operator',
            'dedicated fleet dispatcher' => 'Dedicated Fleet & BAST Dispatcher',
            'finance ocr officer' => 'Finance & OCR Settlement Officer',
        ];
    }

    public static function roleDefaultModulesMap(): array
    {
        return [
            'company admin' => ['dashboard', 'cold_chain_ops', 'deliveries', 'fleet_hr', 'master_data', 'incident_audit', 'settings'],
            'cold chain qa officer' => ['dashboard', 'cold_chain_ops', 'deliveries'],
            'cold storage operator' => ['dashboard', 'cold_chain_ops', 'deliveries', 'master_data'],
            'dedicated fleet dispatcher' => ['dashboard', 'deliveries', 'fleet_hr', 'master_data'],
            'finance ocr officer' => ['dashboard', 'deliveries'],
            'admin on-road monitoring' => ['dashboard', 'deliveries'],
            'admin planner' => ['dashboard', 'deliveries', 'fleet_hr', 'master_data'],
            'driver' => ['deliveries'],
            'user' => ['dashboard', 'deliveries'],
            'admin sq coordinator' => ['dashboard', 'deliveries', 'fleet_hr', 'incident_audit'],
            'admin sq tenco' => ['dashboard', 'deliveries', 'fleet_hr'],
            'coordinator area loading' => ['deliveries', 'fleet_hr'],
            'coordinator area unloading' => ['deliveries', 'fleet_hr'],
        ];
    }

    public static function defaultAllowedModulesForRoles(array $roleNames): array
    {
        $map = self::roleDefaultModulesMap();
        $modules = [];
        foreach ($roleNames as $roleName) {
            foreach ($map[$roleName] ?? ['dashboard'] as $mod) {
                $modules[] = $mod;
            }
        }

        return array_values(array_unique($modules ?: ['dashboard']));
    }
}
