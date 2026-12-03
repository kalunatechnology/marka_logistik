<?php

namespace App\Http\Controllers\Api\V1\User;

use App\Http\Controllers\ApiBaseController;
use App\Http\Resources\Api\V1\User\UserListResource;
use App\Models\User;

class UserController extends ApiBaseController
{
    public function getAllCoordinator()
    {
        try {
            $roles = ['coordinator area loading', 'coordinator area unloading'];
            $data = User::whereHas('roles', function ($query) use ($roles) {
                $query->whereIn('name', $roles);
            })->get();
            $result = new UserListResource($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
