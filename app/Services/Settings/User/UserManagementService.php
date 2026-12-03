<?php

namespace App\Services\Settings\User;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserManagementService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = User::forActiveCompany();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        });

        return $query->paginate(10);
    }

    public function createData($request)
    {
        $inputs = $request->only(['name', 'email']);
        $inputs['password'] = Hash::make($request->password);
        $inputs['company_id'] = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId() ?? 1;

        $user = User::create($inputs);
        $user->syncRoles($request->role_id);


        return $user;
    }

    public function deleteData($id)
    {
        $user = User::forActiveCompany()->findOrFail($id);
        $user->delete();

        return $user;
    }

    public function updateData($id, $request)
    {
        $user = User::forActiveCompany()->findOrFail($id);

        $inputs = $request->only(['name', 'email']);
        $inputs['password'] = $request->password ? Hash::make($request->password) : $user->password;
        $user->update($inputs);

        // Sync role after update user
        $user->syncRoles($request->role_id);

        return $user;
    }
}
