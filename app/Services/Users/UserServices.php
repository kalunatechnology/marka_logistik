<?php

namespace App\Services\Users;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\Company\UserRoleCatalog;
use Illuminate\Support\Facades\Hash;

class UserServices
{
    public function getData($request)
    {
        $search = $request->search;
        $scopeFilter = $request->input('user_scope');
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->isSuperAdmin();

        $query = User::with(['roles', 'company']);

        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        if ($activeCompanyId) {
            $query->inCompany()->where('company_id', $activeCompanyId);
        } elseif (!$isSuperAdmin) {
            $query->inCompany()->where('company_id', $authUser?->company_id ?? 1);
        } elseif ($scopeFilter === User::SCOPE_BEYOND_COMPANY) {
            $query->beyondCompany();
        } elseif ($scopeFilter === User::SCOPE_IN_COMPANY) {
            $query->inCompany();
        }

        $query->when($search, function ($q) use ($search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        });

        return $query->orderByRaw("CASE WHEN user_scope = 'beyond_company' THEN 0 ELSE 1 END")
            ->orderByDesc('is_company_admin')
            ->orderBy('name')
            ->paginate(10);
    }

    public function createData($request)
    {
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->isSuperAdmin();

        $requestedScope = $request->input('user_scope', User::SCOPE_IN_COMPANY);
        $userScope = ($isSuperAdmin && $requestedScope === User::SCOPE_BEYOND_COMPANY)
            ? User::SCOPE_BEYOND_COMPANY
            : User::SCOPE_IN_COMPANY;

        $inputs = $request->only(['name', 'email']);
        $inputs['password'] = Hash::make($request->password);
        $inputs['user_scope'] = $userScope;

        if ($userScope === User::SCOPE_BEYOND_COMPANY) {
            $inputs['company_id'] = null;
            $inputs['is_company_admin'] = false;

            $user = User::create($inputs);
            $beyondRoleIds = Role::whereIn('name', UserRoleCatalog::BEYOND_COMPANY_ROLES)->pluck('id')->all();
            $requestedRoleIds = array_intersect((array) $request->role_id, $beyondRoleIds);
            if (!empty($requestedRoleIds)) {
                $user->syncRoles($requestedRoleIds);
            } else {
                $user->syncRoles(['super admin']);
            }
            return $user;
        }

        $targetCompanyId = ($isSuperAdmin && $request->filled('company_id'))
            ? (int) $request->company_id
            : (\App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId() ?? $authUser?->company_id ?? 1);

        $company = Company::find($targetCompanyId);
        $requestedRoleNames = Role::whereIn('id', (array) $request->role_id)->pluck('name')->all();
        $selectedRoleNames = UserRoleCatalog::sanitizeInCompanyRoles($requestedRoleNames, $company);
        $selectedRoleIds = Role::whereIn('name', $selectedRoleNames)->pluck('id')->all();

        $inputs['company_id'] = $targetCompanyId;
        $inputs['is_company_admin'] = in_array(UserRoleCatalog::COMPANY_ADMIN_ROLE, $selectedRoleNames, true);
        $inputs['allowed_modules'] = $request->filled('allowed_modules')
            ? array_values(array_unique((array) $request->input('allowed_modules')))
            : UserRoleCatalog::defaultAllowedModulesForRoles($selectedRoleNames);

        $user = User::create($inputs);
        if (!empty($selectedRoleIds)) {
            $user->syncRoles($selectedRoleIds);
        } elseif ($defaultRole = Role::where('name', 'user')->first()) {
            $user->syncRoles([$defaultRole->id]);
        }

        return $user;
    }

    public function deleteData($id)
    {
        $authUser = auth()->user();
        $user = User::findOrFail($id);

        if ($user->isBeyondCompany() && (!$authUser || !$authUser->isSuperAdmin())) {
            abort(403, 'Tidak memiliki izin untuk menghapus User Beyond Company.');
        }

        if ($authUser && (int) $authUser->id === (int) $user->id) {
            abort(422, 'Tidak dapat menghapus akun yang sedang login.');
        }

        $user->delete();

        return $user;
    }

    public function updateData($id, $request)
    {
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->isSuperAdmin();
        $user = User::findOrFail($id);

        if ($user->isBeyondCompany() && !$isSuperAdmin) {
            abort(403, 'Tidak memiliki izin untuk mengubah User Beyond Company.');
        }

        $requestedScope = $request->input('user_scope', $user->user_scope ?: User::SCOPE_IN_COMPANY);
        $userScope = ($isSuperAdmin && $requestedScope === User::SCOPE_BEYOND_COMPANY)
            ? User::SCOPE_BEYOND_COMPANY
            : User::SCOPE_IN_COMPANY;

        $inputs = $request->only(['name', 'email']);
        $inputs['password'] = $request->password ? Hash::make($request->password) : $user->password;
        $inputs['user_scope'] = $userScope;

        if ($userScope === User::SCOPE_BEYOND_COMPANY) {
            $inputs['company_id'] = null;
            $inputs['is_company_admin'] = false;
            $user->update($inputs);

            $beyondRoleIds = Role::whereIn('name', UserRoleCatalog::BEYOND_COMPANY_ROLES)->pluck('id')->all();
            $requestedRoleIds = array_intersect((array) $request->role_id, $beyondRoleIds);
            if (!empty($requestedRoleIds)) {
                $user->syncRoles($requestedRoleIds);
            } else {
                $user->syncRoles(['super admin']);
            }
            return $user;
        }

        $targetCompanyId = ($isSuperAdmin && $request->filled('company_id'))
            ? (int) $request->company_id
            : ($user->company_id ?? \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId() ?? 1);

        $company = Company::find($targetCompanyId);
        $requestedRoleNames = Role::whereIn('id', (array) $request->role_id)->pluck('name')->all();
        $selectedRoleNames = UserRoleCatalog::sanitizeInCompanyRoles($requestedRoleNames, $company);
        $selectedRoleIds = Role::whereIn('name', $selectedRoleNames)->pluck('id')->all();

        $inputs['company_id'] = $targetCompanyId;
        $inputs['is_company_admin'] = in_array(UserRoleCatalog::COMPANY_ADMIN_ROLE, $selectedRoleNames, true);
        if ($request->has('allowed_modules')) {
            $inputs['allowed_modules'] = array_values(array_unique((array) $request->input('allowed_modules')));
        } elseif (!empty($selectedRoleNames) && empty($user->allowed_modules)) {
            $inputs['allowed_modules'] = UserRoleCatalog::defaultAllowedModulesForRoles($selectedRoleNames);
        }

        $user->update($inputs);
        if (!empty($selectedRoleIds)) {
            $user->syncRoles($selectedRoleIds);
        }

        return $user;
    }
}
