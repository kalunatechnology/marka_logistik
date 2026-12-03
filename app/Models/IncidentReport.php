<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidentReport extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = ['id'];
    public function delivery()
    {
        return $this->hasOne(Delivery::class, 'id', 'delivery_id');
    }


    public function trailer()
    {
        return $this->hasOne(Trailer::class, 'id', 'trailer_id');
    }

    public function createdBy()
    {
        return $this->hasOne(User::class, 'id', 'created_by');
    }

    public function resolvedBy()
    {
        return $this->hasOne(User::class, 'id', 'resolved_by');
    }
}
