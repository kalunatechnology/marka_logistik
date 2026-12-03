<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SOS extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];
    protected $table = 'sos';
}
