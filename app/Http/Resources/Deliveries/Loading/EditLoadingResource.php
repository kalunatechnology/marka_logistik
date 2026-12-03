<?php

namespace App\Http\Resources\Deliveries\Loading;

use Illuminate\Http\Resources\Json\JsonResource;

class EditLoadingResource extends JsonResource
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
            'data' => [
                'id' => $this->id,
                'travel_letter_number' => $this->travel_letter_number ?? '',
                'destination_unloading' => $this->destination_unloading ?? '',
                'pic_coordinator' => $this->loading->pic_coordinator ?? '',
                'loading_in' => $this->loading->loading_in ?? '',
                'loading_out' => $this->loading->loading_out ?? '',
                'destination_unloading_id' => $this->destination_unloading_id,
                'estimation_to_unloading' => $this->estimation_to_unloading,
                'uniform_cleanliness_check_d' => $this->loading->deliveryCheckSopDriver->uniform_cleanliness_check ?? '',
                'matched_path_check_d' => $this->loading->deliveryCheckSopDriver->matched_path_check ?? '',
                'dexterity_check_d' => $this->loading->deliveryCheckSopDriver->dexterity_check ?? '',
                'floor_mat_check_d' => $this->loading->deliveryCheckSopDriver->floor_mat_check ?? '',
                'finger_print_check_d' => $this->loading->deliveryCheckSopDriver->finger_print_check ?? '',
                'uniform_cleanliness_check_ad' => $this->loading->deliveryCheckSopAssistantDriver->uniform_cleanliness_check ?? '',
                'dexterity_check_ad' => $this->loading->deliveryCheckSopAssistantDriver->dexterity_check ?? '',
                'guide_driver_check_ad' => $this->loading->deliveryCheckSopAssistantDriver->guide_driver_check ?? '',
                'finger_print_check_ad' => $this->loading->deliveryCheckSopAssistantDriver->finger_print_check ?? '',
                'loading_operation_sequence_check_ad' => $this->loading->deliveryCheckSopAssistantDriver->loading_operation_sequence_check ?? '',
            ],
            'meta' => [
                'success' => true,
                'message' => 'Data loaded successfully.'
            ]
        ];
    }
}
