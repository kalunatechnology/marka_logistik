<?php

namespace App\Http\Controllers\Users\SuperAdmin;

use App\Actions\Utility\Setting\GetSystemUserMenuAction;
use App\Http\Controllers\AdminBaseController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserRequest;
use App\Http\Resources\Settings\User\SubmitUserResource;
use App\Http\Resources\Settings\User\UserListResource;
use App\Services\Users\SuperAdmin\SuperAdminService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SuperAdminController extends AdminBaseController
{
    private $superAdminService;
    private $getSystemUserMenu;
    public function __construct(SuperAdminService $superAdminService,  GetSystemUserMenuAction $getSystemUserMenu)
    {
        $this->superAdminService = $superAdminService;
        $this->getSystemUserMenu = $getSystemUserMenu;
    }
    public function superAdminIndex()
    {
        return Inertia::render($this->source . 'users/super-admin/Index', [
            "title" => 'Super Admin | User managements',
            "additional" => [
                'menu' => $this->getSystemUserMenu->handle()
            ]
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->superAdminService->getData($request);


            $result = new UserListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(UserRequest $request)
    {
        try {
            $data = $this->superAdminService->createData($request);

            $result = new SubmitUserResource($data, 'Success Create User SuperAdmin');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, UserRequest $request)
    {
        try {
            $data = $this->superAdminService->updateData($id, $request);

            $result = new SubmitUserResource($data, 'Success Create User SuperAdmin');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->superAdminService->deleteData($id);

            $result = new SubmitUserResource($data, 'Success Create User SuperAdmin');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
