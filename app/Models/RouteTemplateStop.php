<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteTemplateStop extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'requires_wac' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function routeTemplate(): BelongsTo
    {
        return $this->belongsTo(RouteTemplate::class, 'route_template_id');
    }

    public function locationPool(): BelongsTo
    {
        return $this->belongsTo(LocationPool::class, 'location_pool_id');
    }
}

