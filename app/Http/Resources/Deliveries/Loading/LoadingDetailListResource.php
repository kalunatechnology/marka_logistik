<?php

namespace App\Http\Resources\Deliveries\Loading;

use App\Models\DeliveryPool;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class LoadingDetailListResource extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->transformCollection($this->collection),
            'meta' => [
                "success" => true,
                "message" => "Success get loading detail / sjkb lists",
                'pagination' => $this->metaData()
            ]
        ];
    }

    private function transformData($data)
    {
        $trailerCheck = $this->logTrailerCheck($data->destinationUnloading);
        return [
            'id' => $data->id,
            'delivery_id' => $data->loading->delivery_id,
            'qr_code_path' => $data->qr_code_path,
            'travel_letter_number' => $data->travel_letter_number,
            'pic_coordinator' => $data->loading->coordinator ?
                [
                    'id' => $data->loading->coordinator->id,
                    'name' => $data->loading->coordinator->name,
                ]
                : null,
            'pic_author' => $data->loading->author ?
                [
                    'id' => $data->loading->author->id,
                    'name' => $data->loading->author->name,
                ] : null,
            'loading_in' => $data->loading->loading_in ?? null,
            'loading_out' => $data->loading->loading_out ?? null,
            'trailer_check' => $trailerCheck ? [
                'id' => $trailerCheck->id,
                'status' => $trailerCheck->upload_status,
                'checked_date' => Carbon::parse($trailerCheck->checked_date)->format('d F Y H:i'),
            ] : null,
            'destination_unloading' => $data->destinationUnloading,
            'estimation_to_unloading' => $data->estimation_to_unloading ?  Carbon::parse($data->estimation_to_unloading)->format('d F Y H:i') : null,
            'unloading' => $data->unloading ? [
                'id' => $data->unloading->id,
                'pic_author' => $data->unloading->author,
                'pic_coordinator' => $data->unloading->coordinator,
                'unloading_in' => $data->unloading->unloading_in,
                'unloading_out' => $data->unloading->unloading_out,
                'status' => $data->unloading->status,
                'created_at' => $data->unloading->created_at,
            ] : null,
            'sop_check' => $this->deliverySopCheck($data->destinationUnloading),
        ];
    }

    private function logTrailerCheck($destinationUnloading)
    {
        $deliveryPool = DeliveryPool::with('deliveryTrailerCheck')->where('id', $destinationUnloading->id)->first();
        if ($deliveryPool) {
            return $deliveryPool->deliveryTrailerCheck;
        }
    }

    private function deliverySopCheck($destinationUnloading)
    {
        $deliveryPool = DeliveryPool::with('deliveryCheckSop')->where('id', $destinationUnloading->id)->first();
        if ($deliveryPool->deliveryCheckSop) {
            return [
                'id' => $deliveryPool->deliveryCheckSop->id,
                'checked_date' => Carbon::parse($deliveryPool->deliveryCheckSop->checked_date)->format('d F Y H:i'),
            ];
        }else{
            return null;
        }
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
