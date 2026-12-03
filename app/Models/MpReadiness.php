<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MpReadiness extends Model
{
    use HasFactory;

    protected $guarded = [];

    // hasMany DailyMpReadiness
    public function dailyMpReadiness()
    {
        return $this->hasMany(DailyMpReadiness::class, 'mp_readiness_id', 'id');
    }
}
