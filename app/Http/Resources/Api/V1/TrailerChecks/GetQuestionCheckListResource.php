<?php

namespace App\Http\Resources\Api\V1\TrailerChecks;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class GetQuestionCheckListResource extends ResourceCollection
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'meta' => [
                "success" => true,
                "message" => "Success get question check list api",
            ],
            'data' => $this->transformCollection($this->collection),
        ];
    }

    private function transformData($data)
    {
        return [
            'title' => $data->name,
            'field_name' => $data->field_name,
            'questions' => $data->traillerQuestions->map(function ($question) {
                return [
                    'id' => $question->id,
                    'question' => $question->question,
                    'field_name' => $question->field_name,
                    'choices' => $question->trailerQuestionChoices->map(function ($choice) {
                        return [
                            'id' => $choice->id,
                            'text' => $choice->text,
                            'value' => $choice->value,
                            'field_name' => $choice->field_name,
                        ];
                    }),
                ];
            }),
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }
}
