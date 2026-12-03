<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Movement\CompanyAppBlueprint;
use App\Models\Movement\MovementProfile;

class CompanyExperienceResolver
{
    public static function resolveForCurrentContext(): array
    {
        $companyId = BelongsToCompany::resolveActiveCompanyId();
        $company = $companyId ? Company::find($companyId) : null;

        $blueprintCode = $company?->app_blueprint_code ?: 'APP_3PL_UNIVERSAL';
        $blueprint = CompanyAppBlueprint::where('code', $blueprintCode)->first()
            ?? CompanyAppBlueprint::where('code', 'APP_3PL_UNIVERSAL')->first();

        if (!$blueprint) {
            return [
                'blueprint_code' => 'APP_3PL_UNIVERSAL',
                'blueprint_name' => 'Universal 3PL & Multi-Modal Control Tower',
                'tagline' => 'Control Tower 3PL, Multimoda, Port Hauling, CFS & Depo Kontainer',
                'default_dashboard_component' => 'MovementControlTowerDashboard',
                'uses_legacy_car_carrier_ui' => false,
                'uses_fleet_management' => true,
                'navigation_schema' => [],
                'domain_vocabulary' => [
                    'movement_label' => 'Pengiriman',
                    'movement_plural' => 'Daftar Pengiriman',
                    'item_label' => 'Item',
                    'handoff_label' => 'Serah Terima',
                    'origin_label' => 'Asal',
                    'destination_label' => 'Tujuan',
                    'custodian_label' => 'Penanggung Jawab',
                    'create_cta' => '+ Buat Pengiriman',
                ],
                'enabled_movement_profile_codes' => [],
                'kpi_widgets' => [],
            ];
        }

        $navigationSchema = $blueprint->navigation_schema ?? [];
        $user = auth()->user();

        if ($user && !$user->isSuperAdmin() && !$user->isCompanyAdmin()) {
            $allowedModules = is_array($user->allowed_modules) && !empty($user->allowed_modules)
                ? $user->allowed_modules
                : UserRoleCatalog::defaultAllowedModulesForRoles($user->getRoleNames()->toArray());

            $navigationSchema = array_values(array_filter($navigationSchema, function ($section) use ($allowedModules) {
                $key = $section['key'] ?? null;
                return $key && in_array($key, $allowedModules, true);
            }));
        }

        return [
            'blueprint_code' => $blueprint->code,
            'blueprint_name' => $blueprint->name,
            'tagline' => $blueprint->tagline,
            'default_dashboard_component' => $blueprint->default_dashboard_component,
            'uses_legacy_car_carrier_ui' => (bool) $blueprint->uses_legacy_car_carrier_ui,
            'uses_fleet_management' => (bool) $blueprint->uses_fleet_management,
            'navigation_schema' => $navigationSchema,
            'domain_vocabulary' => $blueprint->domain_vocabulary ?? [],
            'enabled_movement_profile_codes' => $blueprint->enabled_movement_profile_codes ?? [],
            'kpi_widgets' => $blueprint->kpi_widgets ?? [],
        ];
    }

    public static function availableMovementProfilesForCurrentContext()
    {
        $companyId = BelongsToCompany::resolveActiveCompanyId();
        $experience = static::resolveForCurrentContext();
        $allowedCodes = $experience['enabled_movement_profile_codes'] ?? [];

        return MovementProfile::query()
            ->availableForCompany($companyId, !empty($allowedCodes) ? $allowedCodes : null)
            ->orderBy('cluster_code')
            ->orderBy('id')
            ->get();
    }
}
