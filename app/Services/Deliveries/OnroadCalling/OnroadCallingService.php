<?php

namespace App\Services\Deliveries\OnroadCalling;

use App\Models\DeliveryOnroadCalling;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OnroadCallingService
{
    public function getData($id, $request)
    {
        $query = DeliveryOnroadCalling::query();

        $query->where('delivery_id', $id);
        return $query->paginate(10);
    }

    public function getDataById($id)
    {
        $data = DeliveryOnroadCalling::find($id);
        return $data;
    }

    public function create($id, $request)
    {
        $inputs = $request->only('onroad_calling_step_id', 'estimation_report');
        $inputs['delivery_id'] = $id;
        $inputs['estimation_report'] = $this->formatTimeValue($request->estimation_report);

        Log::info('[Create] onroad calling', [
            'delivery_id' => $id,
            'request' => $inputs,
        ]);

        return DeliveryOnroadCalling::create($inputs);
    }

    public function update($id, $request)
    {
        $data = DeliveryOnroadCalling::findOrFail($id);
        $inputs = $request->only([
            'onroad_calling_step_id',
            'estimation_report',
            'report',
            'actual_report',
            'note',
        ]);

        $inputs['estimation_report'] = $this->formatTimeValue($request->estimation_report) ?? $data->estimation_report;
        $inputs['actual_report'] = $this->formatTimeValue($request->actual_report);
        $inputs['updated_by'] = Auth::user()->id;

        Log::info('[Update] onroad calling', [
            'id' => $id,
            'request' => $inputs,
        ]);

        return $data->update($inputs);
    }

    private function formatTimeValue($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (is_array($value)) {
            $hours = str_pad((string) ($value['hours'] ?? 0), 2, '0', STR_PAD_LEFT);
            $minutes = str_pad((string) ($value['minutes'] ?? 0), 2, '0', STR_PAD_LEFT);
            return "{$hours}:{$minutes}:00";
        }

        $str = trim((string) $value);
        if (preg_match('/^\d{2}:\d{2}$/', $str)) {
            return "{$str}:00";
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $str)) {
            return $str;
        }

        return \Carbon\Carbon::parse($str)->format('H:i:s');
    }

    public function delete($id)
    {
        $data = DeliveryOnroadCalling::findOrFail($id);
        $data->delete();

        return $data;
    }
}
