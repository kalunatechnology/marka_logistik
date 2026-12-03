<?php

namespace App\Http\Requests\Api\V1\TrailerChecks;

use App\Http\Requests\ApiBaseRequest;
use App\Models\TraillerTitleQuestion;
use Illuminate\Support\Facades\Log;

class CreateTrailerCheckRequest extends ApiBaseRequest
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

        // dd($request);
        $questionTitle = TraillerTitleQuestion::pluck('field_name');
        $rules = [
            'delivery_id' => "required|exists:deliveries,id",
            'delivery_pool_id' => "required|exists:delivery_pools,id",
            'category_field' => "required|in:{$questionTitle->implode(',')}",
            'note' => 'nullable|string',
            'image_1' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
            'image_2' => 'nullable|file|max:3072|mimes:jpg,jpeg,png',
        ];

        // check value category field from request exists in database
        $question = TraillerTitleQuestion::where('field_name', $request['category_field'])->first();

        if ($question) {
            foreach ($question->traillerQuestions as $question) {
                $rules[$question->field_name . '_answer_id'] = 'required';
                $rules[$question->field_name . '_answer_value'] = 'required';

                $key = $question->field_name . '_answer_value';
                $answer_value = $request[$key] ?? null;
                if ($answer_value == '0') {
                    $rules[$question->field_name . '_image_1'] = 'required|file|max:3072|mimes:jpg,jpeg,png';
                    $rules[$question->field_name . '_image_2'] = 'file|max:3072|mimes:jpg,jpeg,png';
                }
            }
        }

        return $rules;
    }
}
