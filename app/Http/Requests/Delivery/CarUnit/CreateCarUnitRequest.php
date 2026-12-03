<?php

namespace App\Http\Requests\Delivery\CarUnit;

use Illuminate\Foundation\Http\FormRequest;

class CreateCarUnitRequest extends FormRequest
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
            'car_id' => 'required|exists:cars,id',
            'car_type_id' => 'nullable|exists:car_types,id',
            'car_color_id' => 'required|exists:car_colors,id',
            'chassis_number' => 'required'
        ];
    }
}
