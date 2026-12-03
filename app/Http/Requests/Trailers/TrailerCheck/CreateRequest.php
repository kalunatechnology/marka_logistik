<?php

namespace App\Http\Requests\Trailers\TrailerCheck;

use App\Http\Resources\Trailers\TrailerChecks\GetTrailerCheckQuestionList;
use App\Models\TraillerTitleQuestion;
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
        $request = $this->request->all();
        $dataQuestion = $this->getQuestionData()['data'];

        $rules = [];

        foreach ($dataQuestion as $title) {
            $rules[$title->field_name . '.note'] = 'nullable|string';
            $rules[$title->field_name . '.image'] = 'nullable|file|max:3072|mimes:jpg,jpeg,png';

            // validate question
            foreach ($title->traillerQuestions as $question) {
                $rules[$title->field_name . '.' . $question['field_name'] . '.answer'] = 'required';

                $answer_value = $request[$title->field_name][$question['field_name']]['answer_value'] ?? null;
                $rules[$title->field_name . '.' . $question['field_name'] . '.answer_value'] = 'required';
                
                if ($answer_value == '0') {
                    // image for question required
                    $rules[$title->field_name . '.' . $question['field_name'] . '.image'] = 'required|file|max:3072|mimes:jpg,jpeg,png';
                }
            }
        }

        $rules['trailer_id'] = 'required|exists:trailers,id';
        $rules['status'] = 'required|in:1,0';

        return $rules;
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function messages(){
        // change message validation for required
        // "This field is required"

        $dataQuestion = $this->getQuestionData()['data'];

        $messages = [];

        foreach ($dataQuestion as $title) {
            $messages[$title->field_name . '.note.required'] = 'This field is required';
            $messages[$title->field_name . '.image.required'] = 'This field is required';
            // validate question
            foreach ($title->traillerQuestions as $question) {
                $messages[$title->field_name . '.' . $question['field_name'] . '.answer.required'] = 'This field is required';
                $messages[$title->field_name . '.' . $question['field_name'] . '.answer_value.required'] = 'This field is required';
                $messages[$title->field_name . '.' . $question['field_name'] . '.image.required'] = 'This field is required';
            }
        }

        $messages['trailer_id.required'] = 'This field is required';
        $messages['trailer_id.exists'] = 'Please selected trailer';
        $messages['status.required'] = 'This field is required';
        $messages['status.in'] = 'Please selected status';
        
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
