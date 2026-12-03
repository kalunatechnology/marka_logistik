<?php

namespace App\Http\Requests\LocationPool;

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
        $rules = [
            'name' => 'required',
            'description' => 'nullable',
            'type_area' => 'required',
            'pool_type' => 'required|in:keberangkatan,pool,pool_after_loading,loading,unloading,pulang',
            'is_active' => 'required|boolean',
        ];

        if (!in_array($this->pool_type, ['pool', 'pool_after_loading'])) {
            $rules['latitude'] = 'required';
            $rules['longitude'] = 'required';
            $rules['code'] = 'required';
        } else {
            $rules['latitude'] = 'nullable';
            $rules['longitude'] = 'nullable';
            $rules['code'] = 'nullable';
        }

        return $rules;
    }
}
