<?php

namespace App\Services\Users\Driver;

use App\Models\Driver;
use App\Models\User;
use App\Services\FileServices;
use Illuminate\Support\Facades\Hash;

class DriverService
{
    public function getData($request)
    {
        $search = $request->search;

        // Get Driver
        $query = Driver::query();

        // Filter By Params
        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function getById($id)
    {
        $driver = Driver::findOrFail($id);

        return $driver;
    }

    public function createData($request)
    {
        $fileService = new FileServices();
        $inputs = $request->only([
            'name',
            'email',
            'password',
            'phone_number',
            'born_city',
            'born_date',
            'ktp_number',
            'photo_ktp_path',
            'address',
            'profile_path',
        ]);

        $license = $request->only([
            'license_number',
            'license_category',
            'license_expires',
            'license_file',
        ]);

        if ($request->hasFile('profile_path')) {
            $file = $fileService->uploadFile($request->file('profile_path'), 'user/profile');
            $inputs['profile_path'] = $file;
        }

        if ($request->hasFile('photo_ktp_path')) {
            $file = $fileService->uploadFile($request->file('photo_ktp_path'), 'user/ktp', 'private');
            $inputs['photo_ktp_path'] = $file;
        }

        $inputs['password'] = Hash::make($request->password);

        $user = User::create($inputs)->fresh();

        $user->assignRole('driver');

        if ($request->hasFile('license_file')) {
            $file = $fileService->uploadFile($request->file('license_file'), 'driver/license', 'private');
            $license['license_file'] = $file;
        }

        $driver = Driver::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'license_number' => $license['license_number'],
            'license_category' => $license['license_category'],
            'license_expires' => $license['license_expires'],
            'license_file' => $license['license_file'],
        ]);

        return $driver;
    }

    public function updateData($request, $id)
    {
        $driver = Driver::find($id);

        if (!$driver) {
            throw new \Exception('Driver not found');
        }

        $fileService = new FileServices();

        $inputs = $request->only([
            'name',
            'email',
            'phone_number',
            'born_city',
            'born_date',
            'ktp_number',
            'address',
            'profile_path',
        ]);
        $inputs['password'] = Hash::make($request->password);

        $license = $request->only([
            'license_number',
            'license_category',
            'license_expires',
            'license_file',
        ]);

        if ($request->hasFile('profile_path')) {
            $file = $fileService->uploadFile($request->file('profile_path'), 'user/profile');
            $inputs['profile_path'] = $file;

            // Remove Old File
            $fileService->removeFile($driver->user->profile_path);
        }

        if ($request->hasFile('photo_ktp_path')) {
            $file = $fileService->uploadFile($request->file('photo_ktp_path'), 'user/ktp', 'private');
            $inputs['photo_ktp_path'] = $file;

            // Remove Old File
            $fileService->removeFile($driver->user->photo_ktp_path, 'private');
        }

        $driver->user->update($inputs);

        if ($request->hasFile('license_file')) {
            $file = $fileService->uploadFile($request->file('license_file'), 'driver/license', 'private');
            $license['license_file'] = $file;

            // Remove Old File
            $fileService->removeFile($driver->license_file, 'private');
        }

        $driver->update(array_merge($license, [
            'name' => $driver->user->name,
        ]));

        return $driver;
    }

    public function deleteData($id)
    {
        $file = new FileServices();

        $driver = Driver::findOrFail($id);
        $user = User::findOrFail($driver->user_id);

        if (!$driver) {
            throw new \Exception('Driver not found');
        }

        if ($driver->is_active_work) {
            throw new \Exception('Driver masih dalam perjalanan! tidak dapat dihapus');
        }

        if ($user->profile_path) {
            $file->removeFile($user->profile_path);
        }

        if ($user->photo_ktp_path) {
            $file->removeFile($user->photo_ktp_path);
        }

        if ($driver->license_file) {
            $file->removeFile($driver->license_file);
        }

        $driver->delete();

        $user->delete();

        return $driver;
    }
}
