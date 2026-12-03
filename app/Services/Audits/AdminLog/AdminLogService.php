<?php

namespace App\Services\Audits\AdminLog;

use OwenIt\Auditing\Models\Audit;

class AdminLogService
{
    public function getData($request)
    {
        $search = $request->search;

        // Get company
        $activeCompanyId = \App\Models\Concerns\BelongsToCompany::resolveActiveCompanyId();
        $query = Audit::with('user')->where('platform', 'admin_dashboard');
        if ($activeCompanyId) {
            $query->whereHas('user', function ($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }

        // Filter By Params
        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('event', 'like', '%' . $search . '%');
        });
        
        return $query->paginate(10);
    }
}