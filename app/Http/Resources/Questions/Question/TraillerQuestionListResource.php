<?php

namespace App\Http\Resources\Questions\Question;

use App\Models\TraillerQuestion;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TraillerQuestionListResource extends ResourceCollection
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get user lists",
                'pagination' => $this->metaData(),
            ]
        ];
    }


    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'question' => $data->question,
            'trailler_title_question_id' => $data->trailler_title_question_id,
            'title' => $data->traillerTitleQuestion->name,
            'choices' => $data->trailerQuestionChoices->map(function ($trailerQuestionChoice) {
                return [
                    'id' => $trailerQuestionChoice->id,
                    'text' => $trailerQuestionChoice->text,
                    'value' => $trailerQuestionChoice->value,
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

    private function metaData()
    {
        return [
            "total" => $this->total(),
            "count" => $this->count(),
            "per_page" => (int)$this->perPage(),
            "current_page" => $this->currentPage(),
            "total_pages" => $this->lastPage(),
            "links" => [
                "next" => $this->nextPageUrl()
            ],
        ];
    }
}
