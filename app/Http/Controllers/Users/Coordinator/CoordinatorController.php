<?php

namespace App\Http\Controllers\Users\Coordinator;

use App\Actions\Options\GetRoleOptions;
use App\Actions\Utility\Setting\GetSystemUserMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\UserRequest;
use App\Http\Resources\Settings\User\SubmitUserResource;
use App\Http\Resources\Settings\User\UserListResource;
use App\Services\Users\Coordinator\CoordinatorService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CoordinatorController extends AdminBaseController
{
    private $coordinatorService;
    private $getSystemUserMenu;
    private $roleOptions;
    public function __construct(CoordinatorService $coordinatorService, GetSystemUserMenuAction $getSystemUserMenu, GetRoleOptions $roleOptions)
    {
        $this->coordinatorService = $coordinatorService;
        $this->getSystemUserMenu = $getSystemUserMenu;
        $this->roleOptions = $roleOptions;
    }

    public function coordinatorIndex()
    {
        return Inertia::render($this->source . 'users/coordinator/Index', [
            "title" => 'Coordinator | User managements',
            "additional" => [
                'menu' => $this->getSystemUserMenu->handle(),
                // 'menu' => $this->getSystemSettingMenu->handle()
                'role_list' => $this->roleOptions->coordinatorHandle()
            ]
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->coordinatorService->getData($request);

            $result = new UserListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(UserRequest $request)
    {
        try {
            $data = $this->coordinatorService->createData($request);
            $result = new SubmitUserResource($data, 'Success Create User Koordinator BSP');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, UpdateUserRequest $request)
    {
        try {
            $data = $this->coordinatorService->updateData($id, $request);

            $result = new SubmitUserResource($data, 'Success Update User Koordinator BSP');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->coordinatorService->deleteData($id);

            $result = new SubmitUserResource($data, 'Success Delete User Koordinator BSP');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
