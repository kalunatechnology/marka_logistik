<?php

namespace App\Http\Controllers\Users\Admin;

use App\Actions\Options\GetRoleOptions;
use App\Actions\Utility\Setting\GetSystemUserMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\User\UpdateUserRequest;
use App\Http\Requests\Users\UserRequest;
use App\Http\Resources\Settings\User\SubmitUserResource;
use App\Http\Resources\Settings\User\UserListResource;
use App\Services\Users\Admin\AdminService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminController extends AdminBaseController
{
    private $adminService;
    // private $getSystemSettingMenu;
    private $getSystemUserMenu;
    private $roleOptions;
    public function __construct(AdminService $adminService, GetSystemUserMenuAction $getSystemUserMenu, GetRoleOptions $roleOptions)
    {
        $this->adminService = $adminService;
        $this->getSystemUserMenu = $getSystemUserMenu;
        $this->roleOptions = $roleOptions;
        // $this->getSystemSettingMenu = $getSystemSettingMenu;

    }

    public function adminIndex()
    {

        return Inertia::render($this->source . 'users/admin/Index', [
            "title" => 'Admin | User managements',
            "additional" => [
                'menu' => $this->getSystemUserMenu->handle(),
                'role_list' => $this->roleOptions->adminHandle()
                // 'menu' => $this->getSystemSettingMenu->handle()
            ]
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->adminService->getData($request);
            $result = new UserListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(UserRequest $request)
    {
        try {
            $data = $this->adminService->createData($request);
            $result = new SubmitUserResource($data, 'Success Create User Admin BSP');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, UpdateUserRequest $request)
    {
        try {
            $data = $this->adminService->updateData($id, $request);
            $result = new SubmitUserResource($data, 'Success Update User Admin BSP');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->adminService->deleteData($id);

            $result = new SubmitUserResource($data, 'Success Delete User Admin BSP');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
