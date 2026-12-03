<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryCheckSopAnswer extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $with = ['sopParameter'];

    public function sopParameter()
    {
        return $this->belongsTo(SopParameter::class);
    }
}
