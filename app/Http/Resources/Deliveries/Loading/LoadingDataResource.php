<?php

namespace App\Http\Resources\Deliveries\Loading;

use Illuminate\Http\Resources\Json\JsonResource;

class LoadingDataResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'data' => [
                'id' => $this->id,
                'pic_coordinator' => $this->pic_coordinator,
                'loading_in' => $this->loading_in,
                'loading_out' => $this->loading_out,
                'uniform_cleanliness_check_d' => $this->deliveryCheckSopDriver->uniform_cleanliness_check ?? '',
                'matched_path_check_d' => $this->deliveryCheckSopDriver->matched_path_check ?? '',
                'dexterity_check_d' => $this->deliveryCheckSopDriver->dexterity_check ?? '',
                'floor_mat_check_d' => $this->deliveryCheckSopDriver->floor_mat_check ?? '',
                'finger_print_check_d' => $this->deliveryCheckSopDriver->finger_print_check ?? '',
                'uniform_cleanliness_check_ad' => $this->deliveryCheckSopAssistantDriver->uniform_cleanliness_check ?? '',
                'dexterity_check_ad' => $this->deliveryCheckSopAssistantDriver->dexterity_check ?? '',
                'guide_driver_check_ad' => $this->deliveryCheckSopAssistantDriver->guide_driver_check ?? '',
                'finger_print_check_ad' => $this->deliveryCheckSopAssistantDriver->finger_print_check ?? '',
                'loading_operation_sequence_check_ad' => $this->deliveryCheckSopAssistantDriver->loading_operation_sequence_check ?? '',
            ],
            'meta' => [
                'success' => true,
                'message' => 'Data loaded successfully.'
            ]
        ];
    }
}
