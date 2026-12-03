<?php

namespace App\Http\Resources\Api\V1\Delivery;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryPoolResource extends JsonResource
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
        return [
            'meta' => [
                'success' => true,
                'message' => $this->message,
            ],
            'data' => [
                'id' => $this->id,
                'name' => $this->locationPool->name,
                'type_area' => $this->locationPool->type_area,
                'pool_type' => $this->pool_type,
                'order' => $this->order,
                'status_pool' => (bool) $this->status_pool,
                'is_default' => (bool) $this->is_default,
                'checked_date' => $this->checked_date ? Carbon::parse($this->checked_date)->format('d-m-Y H:i') : null,
                'delivery_trailer_check' => $this->deliveryTrailerCheck ? $this->responseDeliveryTrailerCheck($this->deliveryTrailerCheck) : null,
            ]
        ];
    }

    private function responseDeliveryTrailerCheck($data)
    {
        return [
            'id' => $data->id,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
            'checked_date' => $data->checked_date ? Carbon::parse($data->checked_date)->format('d-m-Y H:i') : null,
            'category_question' => $data->deliveryTrailerCheckQuestions->transform(function ($question) {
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
        ];
    }
}
