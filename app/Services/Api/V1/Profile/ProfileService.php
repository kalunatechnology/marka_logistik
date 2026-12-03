<?php

namespace App\Services\Api\V1\Profile;

use App\Models\User;
use App\Services\FileServices;
use Illuminate\Support\Facades\Hash;

class ProfileService
{
    public function getProfile()
    {
        $user = auth('api')->user();
        $user = User::with(['roles', 'driver'])->find($user->id);
        if (!$user) {
            throw new \Exception('User not found', 404);
        }
        return $user;
    }

    public function updateProfile($request)
    {
        $user = auth('api')->user();

        $inputs = $request->only('name', 'email', 'phone_number', 'born_city', 'born_date', 'ktp_number', 'address');

        $user->update($inputs);

        return $user;
    }

    public function updatePassword($request)
    {
        $current_password = $request->current_password;
        $password = $request->password;
        // check passwordlama
        if (!Hash::check($current_password, auth('api')->user()->password)) {
            throw new \Exception('Email atau Password Anda salah, hub admin bila ingin merubahnya', 400);
        }

        $user = auth('api')->user();
        $user->password = Hash::make($password);
        $user->save();
        return $user;
    }

    public function updateProfilePhoto($request)
    {
        $fileService = new FileServices();
        $file = $request->file('profile_photo');
        $file_name = $fileService->uploadFile($file, 'user/profile');

        $user = auth('api')->user();
        $user->update(['profile_path' => $file_name]);

        return $user;
    }
}
