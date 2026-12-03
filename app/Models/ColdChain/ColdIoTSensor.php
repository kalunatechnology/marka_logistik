<?php

namespace App\Models\ColdChain;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColdIoTSensor extends Model
{
    use HasFactory, BelongsToCompany;

    protected $table = 'cold_iot_sensors';

    protected $guarded = ['id'];

    protected $casts = [
        'calibrated_at' => 'date',
        'calibration_due_at' => 'date',
        'battery_pct' => 'integer',
        'is_active' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isCalibrationExpired(): bool
    {
        if (!$this->calibration_due_at) {
            return false;
        }
        return $this->calibration_due_at->isPast();
    }
}
