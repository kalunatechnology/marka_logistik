<?php

namespace App\Http\Requests\Trailers\Trailer;

use Illuminate\Foundation\Http\FormRequest;

class CreateRequest extends FormRequest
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
            'name' => 'required',
            'plate_number' => 'required|unique:trailers,plate_number',
            'type' => 'required|in:semi-trailer,tansya,single-carrier,triple-carrier',
            'brand' => 'nullable',
            // 'model' => 'nullable',
            'year' => 'nullable|numeric',
            'chassis_number' => 'nullable',
            'engine_number' => 'nullable',
            'color' => 'nullable',
            'image' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'insurance_type' => 'nullable',
            'general_checkup' => 'nullable',
            'is_active' => 'nullable|boolean',

            // stnk
            'stnk_number' => 'required',
            'stnk_file' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'stnk_expired' => 'required|date',

            // kir
            'kir_number' => 'required',
            'kir_file' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'kir_expired' => 'required|date',

            //bpkb
            'bpkb_number' => 'required',
            'bpkb_file' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'bpkb_expired' => 'required|date',

            // cc assurance
            'cc_assurance_number' => 'required',
            'cc_assurance_file' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'cc_assurance_expired' => 'required|date',
        ];
    }
}
