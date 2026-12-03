<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OperationProfile extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'requires_assistant_driver' => 'boolean',
        'requires_pre_trip_wac' => 'boolean',
        'requires_health_apd_check' => 'boolean',
        'requires_rest_area_wac' => 'boolean',
        'requires_sop_behavior_check' => 'boolean',
        'requires_5_side_body_check' => 'boolean',
        'requires_seal_verification' => 'boolean',
        'requires_temperature_log' => 'boolean',
        'allows_external_vendor_fleet' => 'boolean',
        'allows_partial_or_failed_pod' => 'boolean',
        'enabled_detail_tabs' => 'array',
        'is_active' => 'boolean',
    ];
}

