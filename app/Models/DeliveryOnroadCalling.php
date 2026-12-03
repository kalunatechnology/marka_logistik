<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryOnroadCalling extends Model
{
    use HasFactory;

    protected $table = 'delivery_onroad_callings';
    protected $guarded = [];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class, 'delivery_id');
    }

    public function onroadCallingStep()
    {
        return $this->belongsTo(OnroadCallingStep::class, 'onroad_calling_step_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
// const heads = ["#", "Cek", "Laporan", "Est Laporan", "Aktual Laporan", "Keterangan", ""];
