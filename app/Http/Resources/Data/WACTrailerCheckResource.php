<?php

namespace App\Http\Resources\Data;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class WACTrailerCheckResource extends ResourceCollection
{
    // protected $kepulangan;
    // public function __construct($kepulangan)
    // {
    //     $this->kepulangan = $kepulangan;
    // }
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get Car Type lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'delivery_date' => Carbon::parse($data->delivery_date)->format('Y-m-d H:i'),
            'delivery_number' => $data->delivery_number,
            'plate_number' => $data->trailer->plate_number,
            'type' => $data->trailer->type,
            'driver' => $data->driver->name,
            'assistant_driver' => $data->assistantDriver->name,
            'trailerCheckQuestions' => $data->logTrailerCheck->trailerCheckQuestions->map(function ($question) {
                return [
                    'question_name' => $question->trailerTitleQuestion->name,
                    'note' => $question->trailerTitleQuestion->note ?? '-',
                    'answers' => $question->trailerCheckAnswers->map(function ($answer) {
                        return [
                            'question' => $answer->trailerQuestion->question,
                            'answer_text' => $answer->trailerQuestionChoice->text,
                            'answer_value' => $answer->trailerQuestionChoice->value,
                        ];
                    }),
                ];
            }),
            'kepulangan' => $data->deliveryPools->where('pool_type', 'pulang')->first()?->deliveryTrailerCheck != null ?
                $data->deliveryPools->where('pool_type', 'pulang')->first()->deliveryTrailerCheck->deliveryTrailerCheckQuestions->map(function ($question) {
                    return [
                        'question_name' => $question->trailerTitleQuestion->name,
                        'note' => $question->trailerTitleQuestion->note ?? '-',
                        'answers' => $question->deliveryTrailerCheckAnswer->map(function ($answer) {
                            return [
                                'question' => $answer->trailerQuestion->question,
                                'answer_text' => $answer->trailerQuestionChoice->text,
                                'answer_value' => $answer->trailerQuestionChoice->value,
                            ];
                        }),
                    ];
                }) : null,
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
