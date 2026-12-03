<?php

namespace App\Http\Requests\Api\IncidentReport;

use App\Http\Requests\ApiBaseRequest;
use Illuminate\Foundation\Http\FormRequest;

class CreateReportRequest extends ApiBaseRequest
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
            'delivery_id' => 'nullable|exists:deliveries,id',
            'trailer_id' => 'nullable|exists:trailers,id',
            'title' => 'required|string|max:255',
            'note' => 'required|string',
            'image_1_path' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'image_2_path' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
        ];
    }
}
