<?php

namespace App\Http\Requests\Deliveries\Checked;

use Illuminate\Foundation\Http\FormRequest;

class ValidateDriverCheckAPDRequest extends FormRequest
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
            'uniform_driver' => 'required',
            'glove_driver' => 'required',
            'helm_driver' => 'required',
            'shoes_driver' => 'required',
            'driver_status' => 'required',

            'uniform_assistant_driver' => 'required',
            'glove_assistant_driver' => 'required',
            'helm_assistant_driver' => 'required',
            'shoes_assistant_driver' => 'required',
            'assistant_driver_status' => 'required',

            'status' => 'required',
        ];
    }
}
