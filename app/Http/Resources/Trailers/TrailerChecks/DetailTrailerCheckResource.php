<?php

namespace App\Http\Resources\Trailers\TrailerChecks;

use Illuminate\Http\Resources\Json\JsonResource;

class DetailTrailerCheckResource extends JsonResource
{
    private $message;

    public function __construct($resource, $message)
    {
        // Ensure you call the parent constructor
        parent::__construct($resource);
        $this->resource = $resource;
        $this->message = $message;
    }

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $countTrouble = 0;
        $totalQuestions = 0;

        foreach ($this->trailerCheckQuestions as $item) {
            foreach ($item->trailerCheckAnswers as $answer) {
                $totalQuestions++;
                if ($answer->trailerQuestionChoice && ! $answer->trailerQuestionChoice->value) {
                    $countTrouble++;
                }
            }
        }

        return [
            'data' => [
                'id' => $this->id,
                'trailer_id' => $this->trailer_id,
                'status' => $this->status,
                'created_at' => $this->created_at ? $this->created_at->format('d M Y H:i') : null,
                'checked_by' => [
                    'id' => $this->createdBy->id ?? null,
                    'name' => $this->createdBy->name ?? null,
                ],
                'trailer' => [
                    'id' => $this->trailer->id ?? null,
                    'name' => $this->trailer->name ?? null,
                    'plate_number' => $this->trailer->plate_number ?? null,
                ],
                'count_trouble' => $countTrouble,
                'questions' => $totalQuestions,
                'title_questions' => $this->trailerCheckQuestions->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'title' => $item->trailerTitleQuestion->name,
                        'field_name' => $item->trailerTitleQuestion->field_name,
                        'note' => $item->note ?: '',
                        'image_url' => $item->image_path ? config('app.file_upload_endpoint') . "$item->image_path" : null,
                        'questions' => $item->trailerCheckAnswers->map(function ($item) {
                            return [
                                'id' => $item->id,
                                'question' => $item->trailerQuestion->question,
                                'field_name' => $item->trailerQuestion->field_name,
                                'answer' => [
                                    'id' => $item->trailerQuestionChoice->id,
                                    'text' => $item->trailerQuestionChoice->text,
                                    'value' => $item->trailerQuestionChoice->value,
                                    'field_name' => $item->trailerQuestionChoice->field_name,
                                ],
                                'image_url' => $item->image_path ? config('app.file_upload_endpoint') . "$item->image_path" : null,
                                'choices' => $item->trailerQuestion->trailerQuestionChoices->map(function ($item) {
                                    return [
                                        'id' => $item->id,
                                        'text' => $item->text,
                                        'value' => $item->value,
                                        'field_name' => $item->field_name,
                                    ];
                                }),
                            ];
                        }),
                    ];
                }),
            ],
            'meta' => [
                'success' => true,
                'message' => $this->message,
            ],
        ];
    }
}
