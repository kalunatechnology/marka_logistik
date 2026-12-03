<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\ApiBaseController;
use App\Http\Requests\Api\V1\Profile\UpdatePasswordRequest;
use App\Http\Requests\Api\V1\Profile\UpdateProfilePhotoRequest;
use App\Http\Requests\Api\V1\Profile\UpdateProfileRequest;
use App\Http\Resources\Api\V1\Profile\ProfileResource;
use App\Services\Api\V1\Profile\ProfileService;

class ProfileController extends ApiBaseController
{
    private $profileService;

    public function __construct(ProfileService $profileService)
    {
        $this->profileService = $profileService;
    }
    public function getProfile()
    {
        try {
            $data = $this->profileService->getProfile();
            $result = new ProfileResource($data, 'Success Get Profile');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $data = $this->profileService->updateProfile($request);
            $result = new ProfileResource($data, 'Success Update Profile');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateProfilePhoto(UpdateProfilePhotoRequest $request)
    {
        try {
            $data = $this->profileService->updateProfilePhoto($request);
            $result = new ProfileResource($data, 'Success Update Profile Photo');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        try {
            $data = $this->profileService->updatePassword($request);
            $result = new ProfileResource($data, 'Success Update Password');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
