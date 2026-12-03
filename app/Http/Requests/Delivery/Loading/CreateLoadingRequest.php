<?php

namespace App\Http\Requests\Delivery\Loading;

use Illuminate\Foundation\Http\FormRequest;

class CreateLoadingRequest extends FormRequest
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
            'travel_letter_number' => 'required|string',
            'pic_coordinator' => 'required|integer',
            'loading_in' => 'required|date_format:Y-m-d H:i:s',
            'loading_out' => 'required|date_format:Y-m-d H:i:s',
            'destination_unloading_id' => 'required|exists:delivery_pools,id',
            'estimation_to_unloading' => 'required|date_format:Y-m-d H:i:s',
            'checkCarUnitEquipments' => 'required|array',
            'checkCarUnitEquipments.*.car_unit_id' => 'required|string',
            'checkCarUnitEquipments.*.position_car' => 'required|string',
            'checkCarUnitEquipments.*.service_book' => 'required|boolean',
            'checkCarUnitEquipments.*.owner_manual' => 'required|boolean',
            'checkCarUnitEquipments.*.tool_set' => 'required|boolean',
            'checkCarUnitEquipments.*.remote_audio' => 'required|boolean',
            'checkCarUnitEquipments.*.floor_mats' => 'required|boolean',
            'checkCarUnitEquipments.*.spare_tire' => 'required|boolean',
            'checkCarUnitEquipments.*.cek_side_note' => 'nullable|string',
            'checkCarUnitEquipments.*.cek_side_image_note_1' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'checkCarUnitEquipments.*.cek_side_image_note_2' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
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
