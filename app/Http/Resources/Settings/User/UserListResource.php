<?php

namespace App\Http\Resources\Settings\User;

use Illuminate\Http\Resources\Json\ResourceCollection;

class UserListResource extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get user lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'name' => $data->name,
            'email' => $data->email,
            'user_scope' => $data->isBeyondCompany() ? 'beyond_company' : 'in_company',
            'user_scope_label' => $data->isBeyondCompany() ? 'Beyond Company (Platform)' : 'In Company (Tenant)',
            'company_id' => $data->company_id,
            'company_name' => $data->isBeyondCompany()
                ? 'Platform Global (Beyond Company)'
                : ($data->company?->name ?? 'PT Marka Logistik Indonesia'),
            'company_code' => $data->isBeyondCompany()
                ? 'GLOBAL'
                : ($data->company?->code ?? 'MRK'),
            'department' => $data->isBeyondCompany() ? 'Platform Governance' : ($data->department ?? 'Operasional & Dispatch'),
            'division' => $data->isBeyondCompany() ? 'Cross-Tenant' : ($data->division ?? '-'),
            'is_company_admin' => (bool) $data->is_company_admin,
            'allowed_modules' => is_array($data->allowed_modules) ? $data->allowed_modules : [],
            // 'role' => $data->getRoleNames()->first(),
            'role' => $data->getRoleNames(),
            // 'role_id' => $data->roles->pluck('id')[0],
            'role_id' => $data->roles->pluck('id'),
            'phone_number' => $data->phone_number,
            'profile_path' => $data->profile_path ? config('app.file_upload_endpoint') . $data->profile_path : null,
            'born_city' => $data->born_city,
            'born_date' => $data->born_date,
            'ktp_number' => $data->ktp_number,
            'photo_ktp_path' => $data->photo_ktp_path ? config('app.file_upload_endpoint') . $data->photo_ktp_path : null,
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }

    private function metaData()
    {
        return [
            "total" => $this->total(),
            "count" => $this->count(),
            "per_page" => (int)$this->perPage(),
            "current_page" => $this->currentPage(),
            "total_pages" => $this->lastPage(),
            "links" => [
                "next" => $this->nextPageUrl()
            ],
        ];
    }
}
