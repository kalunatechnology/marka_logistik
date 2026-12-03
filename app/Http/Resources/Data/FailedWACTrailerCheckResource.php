<?php

namespace App\Http\Resources\Data;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class FailedWACTrailerCheckResource extends ResourceCollection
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
                $answers = $question->trailerCheckAnswers->map(function ($answer) {
                    $answerValue = $answer->trailerQuestionChoice->value;
                    return $answerValue != 1 ? [
                        'question' => $answer->trailerQuestion->question,
                        'answer_text' => $answer->trailerQuestionChoice->text,
                        'answer_value' => $answerValue,
                    ] : null;
                })->filter(); // Memfilter nilai null dari hasil map

                // Hanya kembalikan question jika ada answers yang tidak null
                return $answers->isNotEmpty() ? [
                    'question_name' => $question->trailerTitleQuestion->name,
                    'note' => $question->trailerTitleQuestion->note ?? '-',
                    'answers' => $answers,
                ] : null; // Mengembalikan null jika tidak ada answers
            })->filter(), // Memfilter nilai null dari hasil akhir


            // 'deliveryTrailerChecks' => $data->deliveryPools->map(function ($pool) {
            //     return [
            //         'pool_type' => $pool->pool_type,
            //         'pool_name' => $pool->locationPool->name,
            //         'trailerCheck' => $pool->deliveryTrailerCheck != null ? $pool->deliveryTrailerCheck->deliveryTrailerCheckQuestions->map(function ($question) {
            //             return [
            //                 'question_name' => $question->trailerTitleQuestion->name,
            //                 'note' => $question->trailerTitleQuestion->note ?? '-',
            //                 'answers' => $question->deliveryTrailerCheckAnswer->map(function ($answer) {
            //                     $answerValue = $answer->trailerQuestionChoice->value;

            //                     return $answerValue == 1 ? null : [
            //                         'question' => $answer->trailerQuestion->question,
            //                         'answer_text' => $answer->trailerQuestionChoice->text,
            //                         'answer_value' => $answer->trailerQuestionChoice->value,
            //                     ];
            //                 })->filter(),
            //             ];
            //         })->filter(function ($question) {
            //             // Hapus pertanyaan jika semua jawabannya null
            //             return $question['answers']->isNotEmpty();
            //         }) : null,
            //     ];
            // })->filter(function ($item) {
            //     // Cek jika semua answers dari trailerCheck adalah null
            //     return $item['trailerCheck'] != null;
            // }),


            'deliveryTrailerChecks' => $data->deliveryPools->map(function ($pool) {
                return [
                    'pool_type' => $pool->pool_type,
                    'pool_name' => $pool->locationPool->name,
                    'trailerCheck' => $pool->deliveryTrailerCheck != null ? $pool->deliveryTrailerCheck->deliveryTrailerCheckQuestions->map(function ($question) {
                        return [
                            'question_name' => $question->trailerTitleQuestion->name,
                            'note' => $question->trailerTitleQuestion->note ?? '-',
                            'answers' => $question->deliveryTrailerCheckAnswer->map(function ($answer) {
                                $answerValue = $answer->trailerQuestionChoice->value;

                                return $answerValue == 1 ? null : [
                                    'question' => $answer->trailerQuestion->question,
                                    'answer_text' => $answer->trailerQuestionChoice->text,
                                    'answer_value' => $answer->trailerQuestionChoice->value,
                                ];
                            })->filter(),
                        ];
                    })->filter(function ($question) {
                        // Hapus pertanyaan jika semua jawabannya null
                        return $question['answers']->isNotEmpty();
                    }) : null,
                ];
            })->filter(function ($item) {
                // Cek jika semua answers dari trailerCheck adalah null
                return $item['trailerCheck'] != null;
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
