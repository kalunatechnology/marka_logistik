<?php

namespace App\Models\Movement;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MovementProfile extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'requires_transport' => 'boolean',
        'requires_stock_reconciliation' => 'boolean',
        'requires_custody_bast' => 'boolean',
        'requires_temperature_monitoring' => 'boolean',
        'requires_quarantine_grading' => 'boolean',
        'requires_epod' => 'boolean',
        'requires_hazmat_compliance' => 'boolean',
        'requires_route_permit' => 'boolean',
        'stage_gates' => 'array',
        'required_documents' => 'array',
        'allowed_dispositions' => 'array',
        'enabled_ui_sections' => 'array',
        'is_active' => 'boolean',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(MovementOrder::class, 'movement_profile_id');
    }

    public function scopeAvailableForCompany(Builder $query, ?int $companyId, ?array $blueprintProfileCodes = null): Builder
    {
        $query->where('is_active', true);

        if ($companyId) {
            $query->where(function (Builder $q) use ($companyId) {
                $q->whereNull('company_id')->orWhere('company_id', $companyId);
            });
        }

        if (!empty($blueprintProfileCodes)) {
            $query->whereIn('code', $blueprintProfileCodes);
        }

        return $query;
    }
}
