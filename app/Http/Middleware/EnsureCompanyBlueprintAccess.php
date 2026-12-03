<?php

namespace App\Http\Middleware;

use App\Services\Company\CompanyExperienceResolver;
use Closure;
use Illuminate\Http\Request;

class EnsureCompanyBlueprintAccess
{
    public function handle(Request $request, Closure $next, string ...$requirements)
    {
        $user = auth()->user();
        if (!$user || $user->isSuperAdmin()) {
            return $next($request);
        }

        $requirement = !empty($requirements) ? implode(',', $requirements) : 'any';
        $experience = CompanyExperienceResolver::resolveForCurrentContext();

        if (str_starts_with($requirement, 'blueprint:')) {
            $allowed = array_filter(array_map('trim', explode(',', substr($requirement, strlen('blueprint:')))));
            $currentCode = $experience['blueprint_code'] ?? 'APP_3PL_UNIVERSAL';

            if (!in_array($currentCode, $allowed, true)) {
                $message = 'Akses ditolak: fitur ini tidak tersedia untuk klasifikasi aplikasi perusahaan Anda (' . $currentCode . ').';
                if ($request->expectsJson() && !$request->header('X-Inertia')) {
                    return response()->json(['meta' => ['success' => false, 'message' => $message]], 403);
                }
                abort(403, $message);
            }
        }

        if ($requirement === 'bsp_integration') {
            $companyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
            $company = $companyId ? \App\Models\Company::find($companyId) : null;
            if (!$company || !$company->has_bsp_integration) {
                $message = 'Akses ditolak: integrasi BSP tidak diaktifkan untuk perusahaan Anda.';
                if ($request->expectsJson() && !$request->header('X-Inertia')) {
                    return response()->json(['meta' => ['success' => false, 'message' => $message]], 403);
                }
                abort(403, $message);
            }
        }

        if ($requirement === 'fleet' && empty($experience['uses_fleet_management'])) {
            abort(403, 'Fitur armada tidak tersedia untuk klasifikasi aplikasi perusahaan Anda.');
        }

        if ($requirement === 'legacy_car_carrier' && empty($experience['uses_legacy_car_carrier_ui'])) {
            abort(403, 'Modul Car Carrier hanya aktif untuk perusahaan dengan klasifikasi Car Carrier.');
        }

        return $next($request);
    }
}
