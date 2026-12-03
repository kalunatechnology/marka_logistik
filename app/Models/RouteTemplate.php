<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RouteTemplate extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function originPool(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'origin_pool_id');
    }

    public function destinationPool(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'destination_pool_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteTemplateStop::class, 'route_template_id')->orderBy('sequence_order');
    }
}

