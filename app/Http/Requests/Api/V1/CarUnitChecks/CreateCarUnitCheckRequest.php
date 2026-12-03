<?php

namespace App\Http\Requests\Api\V1\CarUnitChecks;

use App\Http\Requests\ApiBaseRequest;
use App\Models\CheckSideCarUnit;
use App\Models\CheckSideCarUnitIndicator;
use Illuminate\Foundation\Http\FormRequest;

class CreateCarUnitCheckRequest extends ApiBaseRequest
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
        $request = $this->request->all();
        $checkSideCarUnit = CheckSideCarUnit::all();
        $checkSideCarUnitIndicator = CheckSideCarUnitIndicator::all();

        $rules = [
            "pool_id" => "required|exists:delivery_pools,id",
            "check_side" => "required|array",
        ];

        $rules["check_side.*." . 'car_unit_id'] = 'required|exists:car_units,id';
        $rules["check_side.*." . 'note'] = 'nullable';
        $rules["check_side.*." . 'image_1'] = 'nullable|file|max:3072|mimes:jpg,jpeg,png';
        $rules["check_side.*." . 'image_2'] = 'nullable|file|max:3072|mimes:jpg,jpeg,png';
        $rules["check_side.*." . 'answers'] = "required|array";
        foreach ($checkSideCarUnit as $item) {
            $rules["check_side.*.answers." . $item->field_name] = 'required|array';
            foreach ($checkSideCarUnitIndicator as $indicator) {
                $rules["check_side.*.answers." . $item->field_name . "." . $indicator->field_name] = 'required|boolean';
            }
        }

        foreach ($request['check_side'] as $key => $value) {
            $answers = $value['answers'];
            // dd($answers);
            foreach ($answers as $key2 => $answer) {
                // minimal 1 indicator must be true
                $total = array_sum($answer);

                if ($total == 0) {
                    $rules["check_side.$key.answers.$key2.wajib_isi"] = 'required';
                } else {
                    $rules["check_side.$key.answers.$key2.wajib_isi"] = 'nullable';
                }
            }
        }

        return $rules;
    }

    public function messages()
    {
        return [
            // field wajib_isi
            'check_side.*.answers.*.wajib_isi.required' => 'Minimal 1 indicator harus diisi, silahkan lengkapi data!',
        ];
    }
}
