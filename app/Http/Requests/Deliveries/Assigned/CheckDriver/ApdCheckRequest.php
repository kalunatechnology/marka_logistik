<?php

namespace App\Http\Requests\Deliveries\Assigned\CheckDriver;

use Illuminate\Foundation\Http\FormRequest;

class ApdCheckRequest extends FormRequest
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
            'driver_id' => "required|exists:drivers,id",
            'is_assistant' => "required|boolean",
            'uniform' => "required|boolean",
            'glove' => "required|boolean",
            'helm' => "required|boolean",
            'shoes' => "required|boolean",
            'note_apd_check' => "nullable|string",
            'status_apd' => "required|boolean"
        ];
    }
}
