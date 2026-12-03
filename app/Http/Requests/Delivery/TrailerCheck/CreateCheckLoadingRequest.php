<?php

namespace App\Http\Requests\Delivery\TrailerCheck;

use App\Http\Resources\Trailers\TrailerChecks\GetTrailerCheckQuestionList;
use App\Models\TraillerTitleQuestion;
use Illuminate\Foundation\Http\FormRequest;

class CreateCheckLoadingRequest extends FormRequest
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
        $dataQuestion = $this->getQuestionData()['data'];

        foreach ($dataQuestion as $title) {
            $rules[$title->field_name . '.note'] = 'nullable|string';
            $rules[$title->field_name . '.image_1'] = 'nullable|file|max:3072|mimes:jpg,jpeg,png';
            $rules[$title->field_name . '.image_2'] = 'nullable|file|max:3072|mimes:jpg,jpeg,png';

            // validate question
            foreach ($title->traillerQuestions as $question) {
                $rules[$title->field_name . '.' . $question['field_name'] . '.answer'] = 'required';

                $answer_value = $request[$title->field_name][$question['field_name']]['answer_value'] ?? null;
                $rules[$title->field_name . '.' . $question['field_name'] . '.answer_value'] = 'required';

                if ($answer_value == '0') {
                    // image for question required
                    $rules[$title->field_name . '.' . $question['field_name'] . '.image_1'] = 'required|file|max:3072|mimes:jpg,jpeg,png';
                    $rules[$title->field_name . '.' . $question['field_name'] . '.image_2'] = 'nullable|file|max:3072|mimes:jpg,jpeg,png';
                }
            }
        }

        $rules['delivery_id'] = 'required|exists:deliveries,id';

        return $rules;
    }

    public function messages()
    {
        $dataQuestion = $this->getQuestionData()['data'];

        $messages = [];

        foreach ($dataQuestion as $title) {
            $messages[$title->field_name . '.note.required'] = 'This field is required';
            $messages[$title->field_name . '.image_1.required'] = 'This field is required';
            $messages[$title->field_name . '.image_2.required'] = 'This field is required';
            // validate question
            foreach ($title->traillerQuestions as $question) {
                $messages[$title->field_name . '.' . $question['field_name'] . '.answer.required'] = 'This field is required';
                $messages[$title->field_name . '.' . $question['field_name'] . '.answer_value.required'] = 'This field is required';
                $messages[$title->field_name . '.' . $question['field_name'] . '.image_1.required'] = 'This field is required';
                $messages[$title->field_name . '.' . $question['field_name'] . '.image_2.required'] = 'This field is required';
            }
        }

        return $messages;
    }

    private function getQuestionData()
    {
        try {
            $data = TraillerTitleQuestion::all();
            $result = new GetTrailerCheckQuestionList($data);
            return [
                'data' => $result
            ];
        } catch (\Exception $e) {
            return [
                'error' => $e->getMessage()
            ];
        }
    }
}
