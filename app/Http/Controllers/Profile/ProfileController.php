<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\AdminBaseController;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Profile\ProfileService;
use Inertia\Inertia;

class ProfileController extends AdminBaseController
{
    protected $profileServices;
    public function __construct(ProfileService $profileServices)
    {
        $this->profileServices = $profileServices;
    }

    public function profileIndex()
    {
        return Inertia::render($this->source . 'profile/index', [
            "title" => "Profile Information",
            "data" => $this->profileServices->getDataUser(),
        ]);
    }
    public function getData()
    {
        return $this->profileServices->getDataUser();
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $data = $this->profileServices->updateProfile($request);
            $result = new SubmitDefaultResource($data, 'Success Update Profile');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
    public function updatePassword(UpdatePasswordRequest $request)
    {
        try {
            $data = $this->profileServices->updatePassword($request);
            $result = new SubmitDefaultResource($data, 'Success Update Password');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
