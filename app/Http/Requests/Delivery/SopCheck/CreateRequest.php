<?php

namespace App\Http\Requests\Delivery\SopCheck;

use App\Services\Deliveries\Actived\SopChecks\SopCheckService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $request = $this->request->all();
        $sopService = new SopCheckService();

        $questionDriver = $sopService->generateQuestionParam('driver');
        $questionAssist = $sopService->generateQuestionParam('assistant');

        $rules = [];

        foreach ($questionDriver as $question) {
            $rules['driver.' . $question['field_name'] . '.answer'] = 'required|boolean';
        }

        foreach ($questionAssist as $question) {
            $rules['assistant.' . $question['field_name'] . '.answer'] = 'required|boolean';
        }

        // foreach ($request['driver'] as $key => $value) {
        //     $answer = $value['answer'];

        //     if ($answer == false) {
        //         $rules['driver.' . $key . '.answerFalse'] = 'required';
        //     }
        // }

        return $rules;
    }

    public function messages()
    {
        return [
            'required' => 'The field is required.',
            'boolean' => 'The field must be true or false.',
        ];
    }
}
