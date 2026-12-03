<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CcReadiness extends Model
{
    use HasFactory;

    protected $guarded = [];

    // hasMany DailyCcReadiness
    public function dailyCcReadiness()
    {
        return $this->hasMany(DailyCcReadiness::class, 'cc_readiness_id', 'id');
    }
}
