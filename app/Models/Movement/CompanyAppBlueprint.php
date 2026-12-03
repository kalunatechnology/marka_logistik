<?php

namespace App\Models\Movement;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyAppBlueprint extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'uses_legacy_car_carrier_ui' => 'boolean',
        'uses_fleet_management' => 'boolean',
        'navigation_schema' => 'array',
        'domain_vocabulary' => 'array',
        'enabled_movement_profile_codes' => 'array',
        'kpi_widgets' => 'array',
        'is_active' => 'boolean',
    ];
}
