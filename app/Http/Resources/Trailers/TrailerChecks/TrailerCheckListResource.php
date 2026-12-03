<?php

namespace App\Http\Resources\Trailers\TrailerChecks;

use App\Models\TrailerCheck;
use App\Models\TraillerQuestion;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TrailerCheckListResource extends ResourceCollection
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
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get Trailer Check lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function getCountTroubleCheck($id)
    {
        $trailerCheck = TrailerCheck::with('trailerCheckQuestions')->find($id);
        $trouble = 0;

        foreach ($trailerCheck->trailerCheckQuestions as $question) {
            foreach ($question->trailerCheckAnswers as $answer) {
                $value = $answer->trailerQuestionChoice->value;
                if (!is_null($value) && $value == '0') {
                    $trouble += 1;
                }
            }
        }

        return $trouble;
    }

    private function transformData($data)
    {
        $questions = TraillerQuestion::count();
        return [
            'id' => $data->id,
            'trailer_name' => $data->trailer->name,
            'plate_number' => $data->trailer->plate_number,
            'created_at' => $data->created_at->format('Y-m-d H:i'),
            'created_by' => $data->createdBy->name,
            'trouble' => $this->getCountTroubleCheck($data->id),
            'questions' => $questions,
            'status' => $data->status,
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
