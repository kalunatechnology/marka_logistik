<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocationPool extends Model
{
    use HasFactory, SoftDeletes, \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];
}
