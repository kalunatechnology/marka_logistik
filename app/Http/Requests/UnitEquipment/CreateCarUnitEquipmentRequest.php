<?php

namespace App\Http\Requests\UnitEquipment;
use Illuminate\Foundation\Http\FormRequest;

class CreateCarUnitEquipmentRequest extends FormRequest{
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
          // ambil id dari request
        $id = $this->request->get('id');
        return [
            'name' => 'required|string|max:255',           
        ];
    }

}

