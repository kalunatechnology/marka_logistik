<?php

namespace App\Http\Requests\Delivery\OnroadCalling;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliveryOnroadRequest extends FormRequest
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
            'onroad_calling_step_id' => "required|exists:onroad_calling_steps,id",
            'estimation_report' => "required",
            'report' => "required|string",
            'actual_report' => "required",
            'note' => "required|string"
        ];
    }
}
