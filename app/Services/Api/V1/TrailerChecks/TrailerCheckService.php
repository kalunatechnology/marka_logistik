<?php

namespace App\Services\Api\V1\TrailerChecks;

use App\Http\Resources\Deliveries\WAC\DeliveryTrailerCheckResource;
use App\Models\Delivery;
use App\Models\DeliveryTrailerCheck;
use App\Models\DeliveryPool;
use App\Models\Role;
use App\Models\TraillerQuestion;
use App\Models\TraillerQuestionChoice;
use App\Models\TraillerTitleQuestion;
use App\Notifications\SendWACNotification;
use App\Services\Deliveries\EmailService;
use App\Services\Deliveries\WAC\WacMonitorService;
use App\Services\FileServices;

class TrailerCheckService
{
    protected $wacMonitorService;
    protected $emailService;

    public function __construct(WacMonitorService $wacMonitorService, EmailService $emailService)
    {
        $this->wacMonitorService = $wacMonitorService;
        $this->emailService = $emailService;
    }
    // Get question data
    public function getQuestionData()
    {
        $data = TraillerTitleQuestion::all();
        return $data;
    }

    public function createData($request)
    {
        $inputs = $request->all();
        $user = auth('api')->user();
        $fileService = new FileServices();

        $delivery = Delivery::find($inputs['delivery_id']);

        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }


        // check if user is assigned to the delivery as driver or assistant driver
        if ($delivery->driver_id != $user->driver->id && $delivery->assistant_driver_id != $user->driver->id) {
            throw new \Exception('You are not assigned to this delivery');
        }

        // check only driver
        /*
        * Disable validation access for driver
        */
        // if ($delivery->driver_id != $user->driver->id) {
        //     throw new \Exception('Anda tidak memiliki akses untuk melakukan pengecekan armada, hanya driver !');
        // }

        $question = TraillerTitleQuestion::where('field_name', $inputs['category_field'])->first();

        $pools = $delivery->deliveryPools;
        // check if delivery have data delivery_trailer_checks per pool
        if (!$pools) {
            throw new \Exception('Delivery not have pools');
        }

        $pool = $pools->where('id', $inputs['delivery_pool_id'])->first();
        // check if pool not found
        if (!$pool) {
            throw new \Exception('Pool not found');
        }

        // check status pool is 1, return throw exception
        if ($pool->status_pool == 1) {
            throw new \Exception('This pool has been checked, status pool true');
        }

        // check if category_field has been checked
        if ($pool->deliveryTrailerCheck) {
            $deliveryTrailerCheck = $pool->deliveryTrailerCheck;
            $deliveryTrailerQuestion = $deliveryTrailerCheck->deliveryTrailerCheckQuestions->where('trailer_title_question_id', $question->id)->first();
            if ($deliveryTrailerQuestion) {
                throw new \Exception('This category has been checked');
            }
        }

        // // check this pool in delivery has been trailer check
        // if ($pool->deliveryTrailerCheck) {
        //     throw new \Exception('This pool has been checked');
        // }


        $deliveryTrailerCheck = $pool->deliveryTrailerCheck;
        // if pool not have delivery_trailer_check, create new delivery_trailer_check
        if (!$deliveryTrailerCheck) {
            $deliveryTrailerCheck = $pool->deliveryTrailerCheck()->create([
                'delivery_id' => $inputs['delivery_id'],
                'delivery_pool_id' => $inputs['delivery_pool_id'],
                'created_by' => $user->id,
                'upload_status' => false,
            ]);
        }

        if ($request->hasFile('image_1')) {
            $image1 = $fileService->uploadFile($request->file('image_1'), "trailer-check/delivery/$question->field_name");
        } else {
            $image1 = null;
        }

        if ($request->hasFile('image_2')) {
            $image2 = $fileService->uploadFile($request->file('image_2'), "trailer-check/delivery/$question->field_name");
        } else {
            $image2 = null;
        }

        // create delivery_trailer_question
        $deliveryTrailerQuestion = $deliveryTrailerCheck->deliveryTrailerCheckQuestions()->create([
            'delivery_trailer_check_id' => $deliveryTrailerCheck->id,
            'trailer_title_question_id' => $question->id,
            'note' => $inputs['note'] ?? null,
            'image_1_path' => $image1,
            'image_2_path' => $image2,
        ])->fresh();


        foreach ($question->traillerQuestions as $traillerQuestion) {
            $answerKey = $traillerQuestion['field_name'] . '_answer_id';
            $answer_id = $inputs[$answerKey];
            $choice = TraillerQuestionChoice::find($answer_id);

            // check if answer is not exist
            if (!$traillerQuestion) {
                throw new \Exception("Answer not found", 1);
            }

            if ($request->hasFile($traillerQuestion->field_name . '_image_1')) {
                $image1 = $fileService->uploadFile($request->file($traillerQuestion->field_name . '_image_1'), "trailer-check/delivery/$question->field_name/$traillerQuestion->field_name");
            } else {
                $image1 = null;
            }

            if ($request->hasFile($traillerQuestion->field_name . '_image_2')) {
                $image2 = $fileService->uploadFile($request->file($traillerQuestion->field_name . '_image_2'), "trailer-check/delivery/$question->field_name/$traillerQuestion->field_name");
            } else {
                $image2 = null;
            }

            $deliveryTrailerQuestion->deliveryTrailerCheckAnswer()->create([
                'delivery_trailer_question_id' => $deliveryTrailerQuestion->id,
                'trailer_question_id' => $traillerQuestion->id,
                'trailer_question_choice_id' => $choice->id,
                'image_1_path' => $image1,
                'image_2_path' => $image2,
            ]);
        }

        return true;
    }

    public function finishChecked($request, $delivery_id, $delivery_pool_id)
    {
        $delivery = Delivery::find($delivery_id);
        $user = auth('api')->user();
        $inputs = $request->only([
            'latitude',
            'longitude'
        ]);

        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $pools = $delivery->deliveryPools;
        // check if delivery have data delivery_trailer_checks per pool
        if (!$pools) {
            throw new \Exception('Delivery not have pools');
        }

        // check if user is assigned to the delivery as driver or assistant driver
        if ($delivery->driver_id != $user->driver->id && $delivery->assistant_driver_id != $user->driver->id) {
            throw new \Exception('You are not assigned to this delivery');
        }

        $pool = $pools->where('id', $delivery_pool_id)->first();
        // check if pool not found
        if (!$pool) {
            throw new \Exception('Pool not found');
        }

        // check status pool is 1, return throw exception
        if ($pool->status_pool == 1) {
            throw new \Exception('This pool has been checked, status pool true');
        }

        // check this pool in delivery has been checked return throw exception
        $deliveryTrailerCheck = $pool->deliveryTrailerCheck;
        if (!$deliveryTrailerCheck) {
            throw new \Exception('This pool has not been checked');
        }

        // update status_pool to 1
        DeliveryPool::where('id', $delivery_pool_id)->update([
            'status_pool' => 1,
            'checked_date' => now(),
        ]);

        // update latitude and longitude
        $deliveryCheck = DeliveryTrailerCheck::where('id', $deliveryTrailerCheck->id)->update([
            'latitude' => $inputs['latitude'],
            'longitude' => $inputs['longitude'],
            'checked_date' => now(),
            'upload_status' => true,
        ]);

        $this->emailService->sendWAC($deliveryTrailerCheck->id, $delivery_id, $delivery_pool_id);

        return $deliveryCheck;
    }
}
