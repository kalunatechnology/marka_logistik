<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogDeliveryOperatorPool extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function deliveryPool()
    {
        return $this->belongsTo(DeliveryPool::class, 'delivery_pool_id', 'id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id', 'id');
    }
}
