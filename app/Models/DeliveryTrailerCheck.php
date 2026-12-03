<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryTrailerCheck extends Model
{
    use HasFactory;

    protected $guarded = [
        "id",
    ];

    protected $with = ['deliveryPool'];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class, 'delivery_id', 'id');
    }

    public function deliveryPool()
    {
        return $this->belongsTo(DeliveryPool::class, 'delivery_pool_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function deliveryTrailerCheckQuestions()
    {
        return $this->hasMany(DeliveryTrailerCheckQuestion::class, 'delivery_trailer_check_id', 'id');
    }
}
