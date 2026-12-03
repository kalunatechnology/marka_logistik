<?php

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileService
{
    public function getDataUser()
    {
        return User::find(Auth::id());
    }
    public function updateProfile($request)
    {
        $user = User::find(Auth::id());
        $inputs = $request->only(['name', 'email']);
        $user->update($inputs);
        return $user;
    }

    public function updatePassword($request)
    {
        if (!Hash::check($request->old_password, auth()->user()->password)) {
            throw new \Exception('Password Lama Tidak Sesuai');
        }

        $user = User::find(auth()->user()->id)->update([
            'password' => Hash::make($request->new_password)
        ]);

        return $user;
    }
}
