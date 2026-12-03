<?php

namespace App\Http\Middleware;

use Inertia\Middleware;
use Illuminate\Http\Request;
use App\Helpers\Menu\Builder;
use App\Helpers\Menu\ModuleAccess;
use App\Actions\Utility\Dashboard\GetSidebarMenuAction;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Defines the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function share(Request $request): array
    {
        // Get Modules
        $sidebarMenu = new GetSidebarMenuAction();
        $modules = $sidebarMenu->handle();

        $builderSidebar = new Builder([
            new ModuleAccess(),
        ]);
        $activeModules = array_values($builderSidebar->transformItems($modules));

        $user = auth()->user();
        $companyContext = null;
        $activeAppExperience = null;

        if ($user) {
            $isSuperAdmin = $user->isSuperAdmin();
            $isCompanyAdmin = $user->isCompanyAdmin();

            $sessionCid = $request->session()->get('active_company_id');
            $isGlobalView = $isSuperAdmin && $sessionCid === 'all';

            $activeCompanyId = $isSuperAdmin
                ? ($isGlobalView ? null : ($sessionCid ?? $user->company_id))
                : $user->company_id;

            $activeCompany = $isGlobalView
                ? null
                : (($activeCompanyId ? \App\Models\Company::find($activeCompanyId) : null)
                    ?? \App\Models\Company::orderBy('id')->first());

            $companyContext = [
                'is_super_admin' => $isSuperAdmin,
                'is_company_admin' => $isCompanyAdmin,
                'user_scope' => $isSuperAdmin ? \App\Models\User::SCOPE_BEYOND_COMPANY : \App\Models\User::SCOPE_IN_COMPANY,
                'is_global_view' => $isGlobalView,
                'role_badge' => $isSuperAdmin
                    ? 'Super Admin'
                    : ($isCompanyAdmin ? 'Company Administrator' : ($user->getRoleNames()->first() ?? 'Team Member')),
                'active_company' => $activeCompany ? [
                    'id' => $activeCompany->id,
                    'name' => $activeCompany->name,
                    'code' => $activeCompany->code,
                    'industry_profile' => $activeCompany->industry_profile,
                    'app_blueprint_code' => $activeCompany->app_blueprint_code ?: 'APP_3PL_UNIVERSAL',
                    'enabled_modules' => $activeCompany->enabled_modules ?? [],
                ] : [
                    'id' => 'all',
                    'name' => 'Semua Perusahaan (Global)',
                    'code' => 'ALL',
                    'industry_profile' => 'MULTI_TENANT',
                    'app_blueprint_code' => 'APP_3PL_UNIVERSAL',
                    'enabled_modules' => ['dashboard', 'deliveries', 'fleet_hr', 'master_data', 'incident_audit', 'settings'],
                ],
                'companies' => $isSuperAdmin
                    ? \App\Models\Company::where('is_active', true)->orderBy('id')->get(['id', 'name', 'code', 'industry_profile', 'app_blueprint_code'])
                    : [],
            ];

            $activeAppExperience = \App\Services\Company\CompanyExperienceResolver::resolveForCurrentContext();
        }

        return array_merge(parent::share($request), [
            'csrf' => csrf_token(),
            'modules' =>  $activeModules,
            'company_context' => $companyContext,
            'activeAppExperience' => $activeAppExperience,
            'admin_data' =>  auth()->check() ? auth()->user() : null,
            'admin_role' =>  auth()->check() ? auth()->user()->getRoleNames() : null,
            // 'admin_role' =>  "User",
            'flash' => [
                'error' => fn() => $request->session()->get('error'),
                'success' => fn() => $request->session()->get('success'),
                'warning' => fn() => $request->session()->get('warning'),
            ],
        ]);
    }
}
