<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnroadCallingStep extends Model
{
    use HasFactory;

    protected $table = 'onroad_calling_steps';

    protected $fillable = [
        'name',
    ];
}
