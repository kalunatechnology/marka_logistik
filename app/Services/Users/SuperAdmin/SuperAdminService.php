<?php

namespace App\Services\Users\SuperAdmin;

use App\Models\Role;
use App\Models\User;
use App\Services\FileServices;
use Illuminate\Support\Facades\Hash;

class SuperAdminService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = User::forActiveCompany()->role('super admin');

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function createData($request)
    {
        $fileService = new FileServices();
        $profile_path = $fileService->uploadFile($request->file('imgProfile'), 'user/profile');
        $photo_ktp_path = $fileService->uploadFile($request->file('imgKtp'), 'user/profile');
        $inputs = $request->only(['name', 'email','phone_number','born_city' ,'born_date','ktp_number']);
        $inputs['password'] = Hash::make($request->password);
        $inputs['profile_path'] = $profile_path;
        $inputs['photo_ktp_path'] = $photo_ktp_path;
        $user = User::create($inputs);

        // Assign role after create user
        $user->assignRole('super admin');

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
        $user = User::findOrFail($id);

        $inputs = $request->only(['name', 'email']);
        $inputs['password'] = $request->password ? Hash::make($request->password) : $user->password;
        $user->update($inputs);

        return $user;
    }
}
