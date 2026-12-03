<?php

namespace App\Http\Controllers\Users;

use App\Actions\Options\GetRoleOptions;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Settings\User\CreateUserRequest;
use App\Http\Requests\Settings\User\UpdateUserRequest;
use App\Http\Resources\Settings\User\SubmitUserResource;
use App\Http\Resources\Settings\User\UserListResource;
use App\Models\Company;
use App\Services\Company\UserRoleCatalog;
use App\Services\Users\UserServices;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserManagementController extends AdminBaseController
{
    private $userServies;
    private $getRoleOptions;
    public function __construct(UserServices $userServies, GetRoleOptions $getRoleOptions)
    {
        $this->userServies = $userServies;
        $this->getRoleOptions = $getRoleOptions;
    }

    public function userIndex()
    {
        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->isSuperAdmin();
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        $activeCompany = $activeCompanyId ? Company::find($activeCompanyId) : null;

        return Inertia::render($this->source . 'users/Index', [
            "title" => 'User Managements',
            "additional" => [
                'is_super_admin' => $isSuperAdmin,
                'role_list' => $this->getRoleOptions->userHandle($activeCompany),
                'beyond_role_list' => $isSuperAdmin ? $this->getRoleOptions->beyondCompanyHandle() : [],
                'role_labels' => UserRoleCatalog::roleLabels(),
                'role_default_modules' => UserRoleCatalog::roleDefaultModulesMap(),
                'module_options' => [
                    ['key' => 'dashboard', 'label' => 'Dashboard & Control Tower'],
                    ['key' => 'cold_chain_ops', 'label' => 'Operasional Cold Chain (CDOB)'],
                    ['key' => 'deliveries', 'label' => 'Distribusi, Order & Pengiriman'],
                    ['key' => 'fleet_hr', 'label' => 'Armada & Driver'],
                    ['key' => 'master_data', 'label' => 'Master Hub, Depo & Klien'],
                    ['key' => 'incident_audit', 'label' => 'Insiden & Audit'],
                    ['key' => 'settings', 'label' => 'Tata Kelola Tenant & User'],
                ],
                'companies' => $isSuperAdmin
                    ? Company::where('is_active', true)->orderBy('id')->get(['id', 'name', 'code', 'app_blueprint_code'])
                    : [],
                'active_company_id' => $activeCompanyId,
            ]
        ]);
    }


    public function getData(Request $request)
    {
        try {
            $data = $this->userServies->getData($request);

            $result = new UserListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateUserRequest $request)
    {
        try {
            $data = $this->userServies->createData($request);

            $result = new SubmitUserResource($data, 'Success Create User');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, UpdateUserRequest $request)
    {
        try {
            $data = $this->userServies->updateData($id, $request);

            $result = new SubmitUserResource($data, 'Success Update User');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->userServies->deleteData($id);

            $result = new SubmitUserResource($data, 'Success Delete User');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
