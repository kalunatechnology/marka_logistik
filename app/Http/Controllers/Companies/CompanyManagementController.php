<?php

namespace App\Http\Controllers\Companies;

use App\Http\Controllers\AdminBaseController;
use App\Models\Company;
use App\Models\OperationProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Company\UserRoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class CompanyManagementController extends AdminBaseController
{
    private function resolveTargetCompany(Request $request): ?Company
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        if ($user->isSuperAdmin()) {
            $cid = $request->input('company_id') ?? $request->session()->get('active_company_id') ?? $user->company_id;
            return ($cid ? Company::find($cid) : null) ?? Company::orderBy('id')->first();
        }

        return $user->company ?? Company::orderBy('id')->first();
    }

    public function index(Request $request): \Inertia\Response
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isCompanyAdmin())) {
            abort(403, 'Hanya Super Admin atau Company Administrator yang dapat mengakses manajemen perusahaan & akses tim.');
        }

        $isSuperAdmin = $user->isSuperAdmin();
        $isGlobalView = $isSuperAdmin && $request->session()->get('active_company_id') === 'all' && !$request->filled('company_id');
        $activeCompany = $this->resolveTargetCompany($request);

        if ($isSuperAdmin && $request->filled('company_id') && $activeCompany) {
            $request->session()->put('active_company_id', $activeCompany->id);
        }

        $companies = $isSuperAdmin
            ? Company::withCount('users')->orderBy('id')->get()->map(function (Company $c) {
                $admins = User::where('company_id', $c->id)->where('is_company_admin', true)->pluck('name', 'email');
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'code' => $c->code,
                    'industry_profile' => $c->industry_profile,
                    'app_blueprint_code' => $c->app_blueprint_code ?: 'APP_3PL_UNIVERSAL',
                    'email' => $c->email,
                    'phone' => $c->phone,
                    'address' => $c->address,
                    'is_active' => (bool) $c->is_active,
                    'enabled_modules' => $c->enabled_modules ?? [],
                    'departments' => $c->departments ?? [],
                    'divisions' => $c->divisions ?? [],
                    'users_count' => $c->users_count,
                    'deliveries_count' => \App\Models\Delivery::withoutGlobalScopes()->where('company_id', $c->id)->count()
                        + \App\Models\Movement\MovementOrder::withoutGlobalScopes()->where('company_id', $c->id)->count(),
                    'trailers_count' => \App\Models\Trailer::withoutGlobalScopes()->where('company_id', $c->id)->count(),
                    'drivers_count' => \App\Models\Driver::withoutGlobalScopes()->where('company_id', $c->id)->count(),
                    'admins' => $admins,
                ];
            })
            : [];

        $activeCompanyStats = $activeCompany ? [
            'users_count' => User::where('company_id', $activeCompany->id)->count(),
            'deliveries_count' => \App\Models\Delivery::withoutGlobalScopes()->where('company_id', $activeCompany->id)->count()
                + \App\Models\Movement\MovementOrder::withoutGlobalScopes()->where('company_id', $activeCompany->id)->count(),
            'trailers_count' => \App\Models\Trailer::withoutGlobalScopes()->where('company_id', $activeCompany->id)->count(),
            'drivers_count' => \App\Models\Driver::withoutGlobalScopes()->where('company_id', $activeCompany->id)->count(),
        ] : null;

        $teamMembers = ($activeCompany || $isGlobalView)
            ? User::with(['roles', 'company'])
                ->inCompany()
                ->when(!$isGlobalView && $activeCompany, fn ($q) => $q->where('company_id', $activeCompany->id))
                ->whereDoesntHave('roles', function ($q) {
                    $q->whereIn('name', UserRoleCatalog::LEGACY_BEYOND_COMPANY_ROLES);
                })
                ->orderByDesc('is_company_admin')
                ->orderBy('name')
                ->get()
                ->map(function (User $u) use ($activeCompany) {
                    $memberCompany = $u->company ?? $activeCompany;
                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'email' => $u->email,
                        'phone_number' => $u->phone_number,
                        'company_id' => $u->company_id ?? $memberCompany?->id,
                        'company_name' => $memberCompany?->name ?? 'Belum Terkait PT',
                        'company_code' => $memberCompany?->code ?? '-',
                        'app_blueprint_code' => $memberCompany?->app_blueprint_code ?: 'APP_3PL_UNIVERSAL',
                        'user_scope' => $u->user_scope ?: User::SCOPE_IN_COMPANY,
                        'is_company_admin' => (bool) $u->is_company_admin,
                        'roles' => $u->getRoleNames()->values(),
                        'primary_role' => $u->getRoleNames()->first() ?? 'user',
                        'department' => $u->department ?: (($memberCompany?->departments[0] ?? 'Operasional & Dispatch')),
                        'division' => $u->division ?: (($memberCompany?->divisions[0] ?? 'Divisi Utama')),
                        'allowed_modules' => $u->allowed_modules ?? ($memberCompany?->enabled_modules ?? []),
                    ];
                })
            : [];

        $beyondCompanyUsers = $isSuperAdmin
            ? User::with('roles')
                ->where(function ($q) {
                    $q->where('user_scope', User::SCOPE_BEYOND_COMPANY)
                        ->orWhereHas('roles', function ($rq) {
                            $rq->whereIn('name', UserRoleCatalog::LEGACY_BEYOND_COMPANY_ROLES);
                        });
                })
                ->orderBy('name')
                ->get()
                ->map(function (User $u) {
                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'email' => $u->email,
                        'phone_number' => $u->phone_number,
                        'user_scope' => User::SCOPE_BEYOND_COMPANY,
                        'roles' => $u->getRoleNames()->values(),
                        'primary_role' => $u->getRoleNames()->first() ?? 'super admin',
                    ];
                })
            : [];

        $availableRoles = UserRoleCatalog::allowedInCompanyRoleNames($activeCompany);
        $rolesByCompany = $isSuperAdmin
            ? Company::orderBy('id')->get()->mapWithKeys(fn (Company $c) => [
                $c->id => UserRoleCatalog::allowedInCompanyRoleNames($c),
            ])->all()
            : ($activeCompany ? [$activeCompany->id => $availableRoles] : []);

        return Inertia::render($this->source . 'companies/Index', [
            'title' => 'Multi-Company & Team Access Control',
            'additional' => [
                'is_super_admin' => $isSuperAdmin,
                'is_company_admin' => $user->isCompanyAdmin(),
                'is_global_view' => $isGlobalView,
                'companies' => $companies,
                'active_company' => $activeCompany,
                'active_company_stats' => $activeCompanyStats,
                'team_members' => $teamMembers,
                'beyond_company_users' => $beyondCompanyUsers,
                'beyond_company_roles' => UserRoleCatalog::beyondCompanyRoleNames(),
                'role_labels' => UserRoleCatalog::roleLabels(),
                'module_catalog' => Company::availableModuleCatalog(),
                'app_blueprints' => \App\Models\Movement\CompanyAppBlueprint::where('is_active', true)
                    ->orderBy('id')
                    ->get([
                        'code',
                        'name',
                        'tagline',
                        'description',
                        'uses_fleet_management',
                        'uses_legacy_car_carrier_ui',
                        'default_dashboard_component',
                        'enabled_movement_profile_codes',
                        'domain_vocabulary',
                    ]),
                'available_roles' => $availableRoles,
                'roles_by_company' => $rolesByCompany,
                'operation_profiles' => OperationProfile::where('is_active', true)->pluck('name', 'code'),
            ],
        ]);
    }

    public function switchCompany(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isSuperAdmin()) {
            return response()->json(['meta' => ['success' => false, 'message' => 'Hanya Super Admin yang dapat berpindah perusahaan']], 403);
        }

        $companyId = $request->input('company_id');
        if ($companyId === 'all' || empty($companyId)) {
            $request->session()->put('active_company_id', 'all');
        } else {
            $company = Company::findOrFail($companyId);
            $request->session()->put('active_company_id', $company->id);
        }

        return response()->json([
            'meta' => ['success' => true, 'message' => 'Konteks perusahaan berhasil diubah'],
        ]);
    }

    public function storeCompany(Request $request)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat menambah perusahaan');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'code' => 'required|string|max:32|unique:companies,code',
            'industry_profile' => 'nullable|string|max:64',
            'app_blueprint_code' => 'nullable|string|in:APP_3PL_UNIVERSAL,APP_WAREHOUSE_DIST,APP_COLD_CHAIN_FOOD,APP_CORPORATE_ASSET',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'enabled_modules' => 'nullable|array',
            'admin_name' => 'nullable|string|max:191',
            'admin_email' => 'nullable|email|unique:users,email',
            'admin_password' => 'nullable|string|min:6',
        ]);

        $allKeys = collect(Company::availableModuleCatalog())->pluck('key')->toArray();

        $company = Company::create([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'industry_profile' => $validated['industry_profile'] ?: 'FTL_TRUCKING',
            'app_blueprint_code' => $validated['app_blueprint_code'] ?: 'APP_3PL_UNIVERSAL',
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
            'enabled_modules' => !empty($validated['enabled_modules']) ? $validated['enabled_modules'] : $allKeys,
            'departments' => ['Operasional & Dispatch', 'Fleet & Maintenance', 'Finance & Billing'],
            'divisions' => ['Divisi Operasional Utama', 'Divisi Distribusi & Hub'],
        ]);

        if (!empty($validated['admin_email'])) {
            $adminUser = User::create([
                'name' => $validated['admin_name'] ?: ('Admin ' . $company->name),
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password'] ?: 'password'),
                'email_verified_at' => now(),
                'company_id' => $company->id,
                'user_scope' => User::SCOPE_IN_COMPANY,
                'is_company_admin' => true,
                'department' => 'Operasional & Dispatch',
                'division' => 'Divisi Operasional Utama',
                'allowed_modules' => $company->enabled_modules,
            ]);
            if (Role::where('name', 'company admin')->exists()) {
                $adminUser->syncRoles(['company admin']);
            }
        }

        $request->session()->put('active_company_id', $company->id);

        return response()->json([
            'data' => $company,
            'meta' => ['success' => true, 'message' => 'Perusahaan baru & Admin Company berhasil dibuat'],
        ]);
    }

    public function updateCompany(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengubah perusahaan');
        }

        $company = Company::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'code' => 'required|string|max:32|unique:companies,code,' . $company->id,
            'industry_profile' => 'nullable|string|max:64',
            'app_blueprint_code' => 'nullable|string|in:APP_3PL_UNIVERSAL,APP_WAREHOUSE_DIST,APP_COLD_CHAIN_FOOD,APP_CORPORATE_ASSET',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'enabled_modules' => 'nullable|array',
        ]);

        $company->update([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'industry_profile' => $validated['industry_profile'] ?: $company->industry_profile,
            'app_blueprint_code' => $validated['app_blueprint_code'] ?: $company->app_blueprint_code,
            'email' => $validated['email'] ?? $company->email,
            'phone' => $validated['phone'] ?? $company->phone,
            'address' => $validated['address'] ?? $company->address,
            'is_active' => $validated['is_active'] ?? $company->is_active,
            'enabled_modules' => $validated['enabled_modules'] ?? $company->enabled_modules,
        ]);

        return response()->json([
            'data' => $company,
            'meta' => ['success' => true, 'message' => 'Data perusahaan & modul berhasil diperbarui'],
        ]);
    }

    public function inviteTeamMember(Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser || (!$authUser->isSuperAdmin() && !$authUser->isCompanyAdmin())) {
            abort(403, 'Tidak memiliki izin untuk mengundang anggota tim.');
        }

        $company = ($authUser->isSuperAdmin() && $request->filled('company_id'))
            ? Company::findOrFail((int) $request->input('company_id'))
            : $this->resolveTargetCompany($request);
        if (!$company) {
            abort(404, 'Perusahaan tidak ditemukan');
        }

        $validated = $request->validate([
            'company_id' => 'nullable|integer|exists:companies,id',
            'name' => 'required|string|max:191',
            'email' => 'required|email|unique:users,email',
            'password' => 'nullable|string|min:6',
            'role' => 'nullable|string',
            'department' => 'nullable|string|max:191',
            'division' => 'nullable|string|max:191',
            'is_company_admin' => 'nullable|boolean',
            'allowed_modules' => 'nullable|array',
        ]);

        $approved = $company->enabled_modules ?? [];
        $allowed = !empty($validated['allowed_modules'])
            ? array_values(array_intersect($validated['allowed_modules'], $approved))
            : $approved;

        $isCompanyAdmin = (bool) ($validated['is_company_admin'] ?? false);
        $requestedRole = $isCompanyAdmin ? UserRoleCatalog::COMPANY_ADMIN_ROLE : ($validated['role'] ?: 'admin planner');
        $sanitizedRoles = UserRoleCatalog::sanitizeInCompanyRoles([$requestedRole], $company);
        $finalRole = $sanitizedRoles[0] ?? 'admin planner';
        if ($finalRole === UserRoleCatalog::COMPANY_ADMIN_ROLE) {
            $isCompanyAdmin = true;
        }

        $member = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password'] ?: 'password'),
            'email_verified_at' => now(),
            'company_id' => $company->id,
            'user_scope' => User::SCOPE_IN_COMPANY,
            'is_company_admin' => $isCompanyAdmin,
            'department' => $validated['department'] ?: ($company->departments[0] ?? 'Operasional & Dispatch'),
            'division' => $validated['division'] ?: ($company->divisions[0] ?? 'Divisi Utama'),
            'allowed_modules' => $allowed,
        ]);

        if (Role::where('name', $finalRole)->exists()) {
            $member->syncRoles([$finalRole]);
        }

        return response()->json([
            'data' => $member,
            'meta' => ['success' => true, 'message' => 'Anggota tim (In Company) berhasil ditambahkan ke ' . $company->name],
        ]);
    }

    public function updateTeamMemberAccess(Request $request, $userId)
    {
        $authUser = auth()->user();
        if (!$authUser || (!$authUser->isSuperAdmin() && !$authUser->isCompanyAdmin())) {
            abort(403, 'Tidak memiliki izin untuk mengubah akses anggota tim.');
        }

        $company = $this->resolveTargetCompany($request);
        $member = $authUser->isSuperAdmin()
            ? User::inCompany()->findOrFail($userId)
            : User::inCompany()->where('company_id', $company?->id)->findOrFail($userId);

        if ($authUser->isSuperAdmin() && $request->filled('company_id')) {
            $company = Company::findOrFail((int) $request->input('company_id'));
        } else {
            $company = $member->company ?? $company;
        }

        $approved = $company->enabled_modules ?? [];
        $requestedModules = $request->input('allowed_modules', []);
        $allowed = array_values(array_intersect($requestedModules, $approved));

        $requestedRoles = [];
        if ($request->filled('roles') && is_array($request->roles)) {
            $requestedRoles = $request->roles;
        } elseif ($request->filled('role')) {
            $requestedRoles = [$request->role];
        }

        $validRoles = UserRoleCatalog::sanitizeInCompanyRoles($requestedRoles, $company);
        $isCompanyAdmin = $request->has('is_company_admin')
            ? (bool) $request->input('is_company_admin')
            : (bool) $member->is_company_admin;

        if ($isCompanyAdmin && !in_array(UserRoleCatalog::COMPANY_ADMIN_ROLE, $validRoles, true)) {
            array_unshift($validRoles, UserRoleCatalog::COMPANY_ADMIN_ROLE);
        } elseif (!$isCompanyAdmin) {
            $validRoles = array_values(array_filter(
                $validRoles,
                fn (string $r) => $r !== UserRoleCatalog::COMPANY_ADMIN_ROLE
            ));
        }

        $member->update([
            'company_id' => $company?->id ?? $member->company_id,
            'user_scope' => User::SCOPE_IN_COMPANY,
            'department' => $request->input('department', $member->department),
            'division' => $request->input('division', $member->division),
            'is_company_admin' => $isCompanyAdmin || in_array(UserRoleCatalog::COMPANY_ADMIN_ROLE, $validRoles, true),
            'allowed_modules' => $allowed,
        ]);

        if (!empty($validRoles)) {
            $member->syncRoles($validRoles);
        }

        return response()->json([
            'data' => $member,
            'meta' => ['success' => true, 'message' => 'Akses operasional & unit organisasi berhasil disimpan'],
        ]);
    }

    public function storeBeyondUser(Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser || !$authUser->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin (Beyond Company) yang dapat mengelola user Beyond Company.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|unique:users,email',
            'password' => 'nullable|string|min:6',
            'phone_number' => 'nullable|string|max:50',
            'role' => 'nullable|string',
        ]);

        $requestedRole = $validated['role'] ?? 'super admin';
        $roleName = in_array($requestedRole, UserRoleCatalog::BEYOND_COMPANY_ROLES, true)
            ? $requestedRole
            : 'super admin';

        $beyondUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password'] ?: 'password'),
            'phone_number' => $validated['phone_number'] ?? null,
            'email_verified_at' => now(),
            'user_scope' => User::SCOPE_BEYOND_COMPANY,
            'company_id' => null,
            'is_company_admin' => false,
        ]);

        if (Role::where('name', $roleName)->exists()) {
            $beyondUser->syncRoles([$roleName]);
        }

        return response()->json([
            'data' => $beyondUser,
            'meta' => ['success' => true, 'message' => 'User Beyond Company (Super Admin) berhasil ditambahkan'],
        ]);
    }

    public function updateBeyondUser(Request $request, $userId)
    {
        $authUser = auth()->user();
        if (!$authUser || !$authUser->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin (Beyond Company) yang dapat mengubah user Beyond Company.');
        }

        $target = User::findOrFail($userId);
        if (!$target->isBeyondCompany()) {
            abort(422, 'User ini bukan user Beyond Company.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|unique:users,email,' . $target->id,
            'password' => 'nullable|string|min:6',
            'phone_number' => 'nullable|string|max:50',
        ]);

        $target->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'] ?? $target->phone_number,
            'password' => !empty($validated['password']) ? Hash::make($validated['password']) : $target->password,
            'user_scope' => User::SCOPE_BEYOND_COMPANY,
            'company_id' => null,
            'is_company_admin' => false,
        ]);

        if (Role::where('name', 'super admin')->exists() && !$target->hasRole('super admin')) {
            $target->syncRoles(['super admin']);
        }

        return response()->json([
            'data' => $target,
            'meta' => ['success' => true, 'message' => 'Data User Beyond Company berhasil diperbarui'],
        ]);
    }

    public function deleteBeyondUser(Request $request, $userId)
    {
        $authUser = auth()->user();
        if (!$authUser || !$authUser->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin (Beyond Company) yang dapat menghapus user Beyond Company.');
        }

        if ((int) $authUser->id === (int) $userId) {
            return response()->json([
                'meta' => ['success' => false, 'message' => 'Tidak dapat menghapus akun Super Admin yang sedang aktif digunakan.'],
            ], 422);
        }

        $target = User::findOrFail($userId);
        if (!$target->isBeyondCompany()) {
            abort(422, 'User ini bukan user Beyond Company.');
        }

        $target->delete();

        return response()->json([
            'meta' => ['success' => true, 'message' => 'User Beyond Company berhasil dihapus'],
        ]);
    }

    public function addOrgUnit(Request $request)
    {
        $company = $this->resolveTargetCompany($request);
        if (!$company) {
            abort(404, 'Perusahaan tidak ditemukan');
        }

        $validated = $request->validate([
            'type' => 'required|in:department,division',
            'name' => 'required|string|max:120',
        ]);

        if ($validated['type'] === 'department') {
            $list = $company->departments ?? [];
            if (!in_array($validated['name'], $list, true)) {
                $list[] = $validated['name'];
            }
            $company->update(['departments' => array_values($list)]);
        } else {
            $list = $company->divisions ?? [];
            if (!in_array($validated['name'], $list, true)) {
                $list[] = $validated['name'];
            }
            $company->update(['divisions' => array_values($list)]);
        }

        return response()->json([
            'data' => $company,
            'meta' => ['success' => true, 'message' => 'Unit organisasi baru berhasil ditambahkan'],
        ]);
    }

    public function removeOrgUnit(Request $request)
    {
        $company = $this->resolveTargetCompany($request);
        if (!$company) {
            abort(404, 'Perusahaan tidak ditemukan');
        }

        $validated = $request->validate([
            'type' => 'required|in:department,division',
            'name' => 'required|string',
        ]);

        if ($validated['type'] === 'department') {
            $list = array_values(array_filter($company->departments ?? [], fn ($item) => $item !== $validated['name']));
            $company->update(['departments' => $list]);
        } else {
            $list = array_values(array_filter($company->divisions ?? [], fn ($item) => $item !== $validated['name']));
            $company->update(['divisions' => $list]);
        }

        return response()->json([
            'data' => $company,
            'meta' => ['success' => true, 'message' => 'Unit organisasi berhasil dihapus'],
        ]);
    }
}
