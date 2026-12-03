<?php

namespace App\Services\Deliveries;

use App\Http\Resources\Deliveries\WAC\DeliveryTrailerCheckResource;
use App\Models\Delivery;
use App\Models\DeliveryPool;
use App\Models\DeliveryTrailerCheck;
use App\Models\Role;
use App\Models\TrailerCheck;
use App\Models\TraillerQuestion;
use App\Notifications\SendTrailerCheckNotification;
use App\Notifications\SendWACNotification;

class EmailService
{
    public function sendWAC($delivery_trailer_check_id, $delivery_id, $delivery_pool_id)
    {

        $trailerCheck = DeliveryTrailerCheck::find($delivery_trailer_check_id);

        $trailerResource = new DeliveryTrailerCheckResource($trailerCheck, 'Success get trailer check detail in pool state');

        $delivery = Delivery::find($delivery_id);

        $pool = DeliveryPool::find($delivery_pool_id);

        $questions = TraillerQuestion::count();
        $count_trouble = $this->getCountTroubleCheck($delivery_trailer_check_id);

        $role = Role::whereIn('name', ['Marka Logistik Superadmin', 'super admin', 'BSP Superadmin'])->first();
        $user_superadmin = $role ? $role->users()->get() : collect();
        foreach ($user_superadmin as $user) {
            try {
                $user->notify(new SendWACNotification($delivery, $pool, $trailerCheck, $trailerResource, $count_trouble, $questions));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('SendWACNotification failed: ' . $e->getMessage());
            }
        }
    }
    public function sendTrailerCheckEmail($id)
    {
        $trailerCheck = TrailerCheck::find($id);
        $count_trouble = $this->getCountTroubleTrailerCheck($id);
        $questions = TraillerQuestion::count();
        $role = Role::whereIn('name', ['Marka Logistik Superadmin', 'super admin', 'BSP Superadmin'])->first();
        $user_superadmin = $role ? $role->users()->get() : collect();
        foreach ($user_superadmin as $user) {
            try {
                $user->notify(new SendTrailerCheckNotification($trailerCheck, $count_trouble, $questions));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('SendTrailerCheckNotification failed: ' . $e->getMessage());
            }
        }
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

    private function getCountTroubleTrailerCheck($id)
    {
        $trailerCheck = TrailerCheck::find($id);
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
}
