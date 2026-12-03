<?php

namespace App\Services\Users\Admin;

use App\Models\Role;
use App\Models\User;
use App\Services\FileServices;
use Illuminate\Support\Facades\Hash;

class AdminService
{
    public function getData($request)
    {
        $search = $request->search;
        $request->validate([
            'born_date' => 'date'
        ]);
        $roles = ['admin planner', 'admin sq coordinator', 'admin sq tenco', 'admin on-road monitoring'];
        $query = User::forActiveCompany()->whereHas('roles', function ($q) use ($roles) {
            $q->whereIn('name', $roles);
        });
        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function createData($request)
    {
        $fileService = new FileServices();
        $inputs = $request->only(['name', 'email', 'phone_number', 'born_city', 'born_date', 'ktp_number']);
        $inputs['password'] = Hash::make($request->password);
        // if ($request->hasFile('profile_path')) {
        //     $profile_path = $fileService->uploadFile($request->file('profile_path'), 'user/profile');
        //     $inputs['profile_path'] = $profile_path;
        // }
        // if ($request->hasFile('photo_ktp_path')) {
        //     $photo_ktp_path = $fileService->uploadFile($request->file('photo_ktp_path'), 'user/ktp');
        //     $inputs['photo_ktp_path'] = $photo_ktp_path;
        // }

        $user = User::create($inputs);

        $role = Role::findOrFail($request->role_id);
        $user->assignRole($role->name);

        return $user;
    }

    public function deleteData($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return $user;
    }

    public function updateData($id, $request)
    {
        $fileService = new FileServices();
        $user = User::findOrFail($id);

        $inputs = $request->only(['name', 'email', 'phone_number', 'born_city', 'born_date', 'ktp_number']);
        $inputs['password'] = $request->password ? Hash::make($request->password) : $user->password;

        // if ($request->hasFile('profile_path')) {
        //     $fileService->removeFile($user->profile_path);
        //     $profile_path = $fileService->uploadFile($request->file('profile_path'), 'user/profile');
        //     $inputs['profile_path'] = $profile_path;
        // }
        // if ($request->hasFile('photo_ktp_path')) {
        //     $fileService->removeFile($user->photo_ktp_path);
        //     $photo_ktp_path = $fileService->uploadFile($request->file('photo_ktp_path'), 'user/ktp');
        //     $inputs['photo_ktp_path'] = $photo_ktp_path;
        // }


        $user->update($inputs);

        $role = Role::findOrFail($request->role_id);
        $user->syncRoles($role->name);
        return $user;
    }
}
