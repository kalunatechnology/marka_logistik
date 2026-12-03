<?php

namespace App\Http\Requests\Deliveries\Assigned\CheckDriver;

use Illuminate\Foundation\Http\FormRequest;

class HealthCheckRequest extends FormRequest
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
            'temperature' => "required|numeric",
            'alcohol' => "required|boolean",
            'blood_pressure_sistolik' => "required|numeric",
            'blood_pressure_diastolik' => "required|numeric",
            'responsibility' => "required|numeric|min:1|max:10",
            'note_health_check' => "nullable|string",
            'status_health' => "required|boolean"
        ];
    }
}
