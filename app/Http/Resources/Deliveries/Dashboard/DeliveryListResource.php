<?php

namespace App\Http\Resources\Deliveries\Dashboard;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class DeliveryListResource extends ResourceCollection
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */

    public function toArray($request)
    {
        return
            $this->transformCollection($this->collection);
    }

    private function transformData($data)
    {
        return [
            'id' => $data->id,


            'trailer_plate_number' => $data->trailer->plate_number ?? '',
            'delivery_date' => Carbon::parse($data->delivery_date)->format('d F Y H:i'),
            'status' => $data->status,
            'destination_unloading' => $data->destinationUnloading->name,

            'travel_letter_number' => isset($data->loading) && $data->loading->loadingDetails != null
                ? $data->loading->loadingDetails->pluck('travel_letter_number')->implode(', ')
                : 'Belum Ada Surat Jalan',

            // optional(optional($data->loading)->loadingDetails)->pluck('travel_letter_number')->implode(', ') ?? 'Belum Ada Surat Jalan',
            // 'travel_letter_number' => $data->loading->loadingDetails->pluck('travel_letter_number')->implode(', ') ?? 'Belum Ada Surat Jalan',
        ];
    }

    private function transformCollection($collection)
    {
        return $collection->transform(function ($data) {
            return $this->transformData($data);
        });
    }
}
