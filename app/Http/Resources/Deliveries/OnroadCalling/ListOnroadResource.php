<?php

namespace App\Http\Resources\Deliveries\OnroadCalling;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ListOnroadResource extends ResourceCollection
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
                "message" => "Success get pools lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,
            'onroad_calling_step_id' => $data->onroad_calling_step_id,
            'delivery_id' => $data->delivery_id,
            'updated_by' => $data->updated_by ?? null,
            'report' => $data->report,
            // 'estimation_report' => $data->estimation_report,
            'estimation_report' => $data->estimation_report,
            'estimation_report_format' => $data->estimation_report ? Carbon::parse($data->estimation_report)->format('H:i') : null,
            'actual_report' => $data->actual_report,
            'actual_report_format' => $data->actual_report ? Carbon::parse($data->actual_report)->format('H:i') : null,
            'note' => $data->note,
            'onroad_calling_step' => $data->onroadCallingStep,
            'delivery' => $data->delivery,
            'updatedBy' => $data->updatedBy,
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
