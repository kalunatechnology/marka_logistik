<?php

namespace App\Http\Resources\Api\V1\Delivery;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class DeliveryPoolsResource extends JsonResource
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
        $userAuth = auth('api')->user();
        return [
            'meta' => [
                'success' => true,
                'message' => $this->message,
            ],
            'data' => [
                'id' => $this->id,
                'delivery_number' => $this->delivery_number,
                'assigned_role' => $this->driver_id == $userAuth->driver->id ? 'driver' : 'assistant_driver',
                'status' => $this->status,
                'pools' => $this->deliveryPools->sortBy('order')->transform(function ($pool) {
                    return [
                        'id' => $pool->id,
                        'name' => $pool->locationPool->name,
                        'type_area' => $pool->locationPool->type_area,
                        'pool_type' => $pool->pool_type,
                        'status_pool' => (bool) $pool->status_pool,
                        'order' => $pool->order,
                        'checked_date' => $pool->checked_date ? Carbon::parse($pool->checked_date)->format('d-m-Y H:i') : null,
                        'delivery_operator_pool_check' => $pool->logDeliveryOperatorPool ? true : false,
                        'delivery_trailer_check' => $pool->deliveryTrailerCheck ? $this->responseDeliveryTrailerCheck($pool->deliveryTrailerCheck) : null,
                        'delivery_car_unit_check' => $pool->deliveryCheckSideCarUnit ? true : false,
                    ];
                }),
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
