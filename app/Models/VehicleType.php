<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleType extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'requires_assistant' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function trailers(): HasMany
    {
        return $this->hasMany(Trailer::class, 'vehicle_type_id');
    }
}

