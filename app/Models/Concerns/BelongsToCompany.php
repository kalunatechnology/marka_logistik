<?php

namespace App\Models\Concerns;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::creating(function ($model) {
            if (empty($model->company_id)) {
                $resolved = static::resolveActiveCompanyId();
                if ($resolved !== null && $resolved > 0) {
                    $model->company_id = $resolved;
                } elseif (app()->runningInConsole() && !auth()->check()) {
                    $model->company_id = 1;
                }
            }
        });

        static::addGlobalScope('company_tenant', function (Builder $builder) {
            $companyId = static::resolveActiveCompanyId();
            if ($companyId === null) {
                return;
            }

            $table = $builder->getModel()->getTable();
            if ($table === 'location_pools') {
                // Allow company-owned pools plus shared default template pools
                $builder->where(function (Builder $q) use ($table, $companyId) {
                    $q->where("{$table}.company_id", $companyId)
                      ->orWhere("{$table}.is_default", true);
                });
            } else {
                $builder->where("{$table}.company_id", $companyId);
            }
        });
    }

    public static function resolveActiveCompanyId(): ?int
    {
        try {
            $user = auth()->user() ?? auth('api')->user();
            if (!$user) {
                return app()->runningInConsole() ? null : 0;
            }

            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                $headerCid = request()?->header('X-Company-ID');
                $sessionCid = request()?->hasSession() ? request()->session()->get('active_company_id') : null;
                $effectiveCid = $headerCid ?: $sessionCid;

                if ($effectiveCid === 'all') {
                    return null;
                }

                if ($effectiveCid && is_numeric($effectiveCid)) {
                    return (int) $effectiveCid;
                }

                return $user->company_id ? (int) $user->company_id : null;
            }

            return $user->company_id ? (int) $user->company_id : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
