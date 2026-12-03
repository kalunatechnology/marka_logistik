<?php

namespace App\Http\Requests\Delivery\Unloading;

use Illuminate\Foundation\Http\FormRequest;

class UnloadingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'loading_detail_id' => 'required|exists:loading_details,id',
            'travel_letter_number' => 'required',
            'pic_coordinator' => 'required|exists:users,id',
            'unloading_in' => 'required|date_format:Y-m-d H:i:s',
            'unloading_out' => 'required|date_format:Y-m-d H:i:s',
            'checkCarUnitEquipments' => 'required|array',
            'checkCarUnitEquipments.*.car_unit_id' => 'required|exists:car_units,id',
            'checkCarUnitEquipments.*.service_book' => 'required|boolean',
            'checkCarUnitEquipments.*.owner_manual' => 'required|boolean',
            'checkCarUnitEquipments.*.tool_set' => 'required|boolean',
            'checkCarUnitEquipments.*.remote_audio' => 'required|boolean',
            'checkCarUnitEquipments.*.floor_mats' => 'required|boolean',
            'checkCarUnitEquipments.*.spare_tire' => 'required|boolean',
            'checkCarUnitEquipments.*.cek_side' => 'required|array',
            'checkCarUnitEquipments.*.cek_side.front' => 'required|array',
            'checkCarUnitEquipments.*.cek_side.left' => 'required|array',
            'checkCarUnitEquipments.*.cek_side.back' => 'required|array',
            'checkCarUnitEquipments.*.cek_side.right' => 'required|array',
            'checkCarUnitEquipments.*.cek_side.roof' => 'required|array',
        ];
    }

    public function messages()
    {
        return [
            'required' => 'This field is required',
        ];
    }
}
