<?php

namespace App\Http\Resources\Deliveries\WAC;

use App\Models\DeliveryTrailerCheck;
use App\Models\TraillerQuestion;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryTrailerCheckResource extends JsonResource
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
        $questions = TraillerQuestion::count();
        return [
            'data' => [
                'id' => $this->id,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'upload_status' => $this->upload_status,
                'checked_date' => $this->checked_date ? Carbon::parse($this->checked_date)->format('d-m-Y H:i') : null,
                'pool' => [
                    'id' => $this->deliveryPool->id,
                    'name' => $this->deliveryPool->locationPool->name,
                    'type_area' => $this->deliveryPool->locationPool->type_area,
                    'pool_type' => $this->deliveryPool->pool_type,
                    'status' => $this->deliveryPool->status_pool,
                    'is_default' => $this->deliveryPool->is_default,
                ],
                'checked_by' => [
                    'id' => $this->createdBy->id,
                    'name' => $this->createdBy->name,
                    'email' => $this->createdBy->email,
                    'phone_number' => $this->createdBy->phone_number,
                    'license_number' => $this->createdBy?->driver?->license_number,
                ],
                'trailer' => [
                    'name' => $this->delivery->trailer->name,
                    'plate_number' => $this->delivery->trailer->plate_number,
                    'type' => $this->delivery->trailer->type,
                ],
                'count_trouble' => $this->getCountTroubleCheck($this->id),
                'questions' => $questions,
                'delivery_trailer_check_title' => $this->deliveryTrailerCheckQuestions->transform(function ($question) {
                    return [
                        'id' => $question->id,
                        'name' => $question->trailerTitleQuestion->name,
                        'field_name' => $question->trailerTitleQuestion->field_name,
                        'note' => $question->note,
                        'image_1_url' => $question->image_1_path ? config('app.file_upload_endpoint') . $question->image_1_path : null,
                        'image_2_url' => $question->image_2_path ? config('app.file_upload_endpoint') . $question->image_2_path : null,
                        'questions' => $question->deliveryTrailerCheckAnswer->transform(function ($answer) {
                            return [
                                'id' => $answer->id,
                                'name' => $answer->trailerQuestion->question,
                                'field_name' => $answer->trailerQuestion->field_name,
                                'selected_answer' => [
                                    'id' => $answer->trailerQuestionChoice->id,
                                    'name' => $answer->trailerQuestionChoice->text,
                                    'field_name' => $answer->trailerQuestionChoice->field_name,
                                    'value' => $answer->trailerQuestionChoice->value,
                                ],
                                'image_1_url' => $answer->image_1_path ? config('app.file_upload_endpoint') . $answer->image_1_path : null,
                                'image_2_url' => $answer->image_2_path ? config('app.file_upload_endpoint') . $answer->image_2_path : null,
                            ];
                        }),
                    ];
                }),
            ],
            'meta' => [
                'success' => true,
                'message' => $this->message,
                'pagination' => (object)[],
            ],
        ];
    }

    private function getCountTroubleCheck($id)
    {
        $trailerCheck = DeliveryTrailerCheck::with('deliveryTrailerCheckQuestions')->find($id);
        $trouble = 0;

        foreach ($trailerCheck->deliveryTrailerCheckQuestions as $question) {
            foreach ($question->deliveryTrailerCheckAnswer as $answer) {
                $value = $answer->trailerQuestionChoice->value;
                if (!is_null($value) && $value == '0') {
                    $trouble += 1;
                }
            }
        }

        return $trouble;
    }
}
