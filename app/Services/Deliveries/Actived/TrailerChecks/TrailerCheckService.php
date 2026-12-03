<?php


namespace App\Services\Deliveries\Actived\TrailerChecks;

use App\Models\Delivery;
use App\Models\DeliveryTrailerCheck;
use App\Models\DeliveryTrailerCheckAnswer;
use App\Models\DeliveryTrailerCheckQuestion;
use App\Models\DeliveryPool;
use App\Models\LoadingDetail;
use App\Models\TraillerQuestionChoice;
use App\Models\TraillerTitleQuestion;
use App\Services\Deliveries\EmailService;
use App\Services\FileServices;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Value\Email;

class TrailerCheckService
{
    protected $emailService;
    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }
    public function getData($delivery_id, $request)
    {
        $status_pool = $request->status_pool;
        $query = DeliveryTrailerCheck::where('delivery_id', $delivery_id);

        if ($status_pool) {
            $query->whereHas('deliveryPool', function ($q) use ($status_pool) {
                $q->where('status_pool', $status_pool);
            });
        }

        return $query->paginate(20);
    }

    public function getDetail($id)
    {
        $delivery_trailer_check = DeliveryTrailerCheck::find($id);
        if (!$delivery_trailer_check) throw new \Exception('Delivery Trailer Check not found', 404);

        return $delivery_trailer_check;
    }

    public function deleteData($id)
    {
        $data = DeliveryTrailerCheck::find($id);

        if (!$data) throw new \Exception('Data not found', 404);

        // change status_pool to false
        DeliveryPool::where('id', $data->pool_id)->update(['status_pool' => false]);

        $data->delete();

        return $data;
    }

    public function storeCheck($delivery_id, $request, $type, $loading_detail_id = null)
    {
        $inputs = $request->all();
        $user = auth()->user();
        $fileService = new FileServices();

        $delivery = Delivery::find($delivery_id);
        if (!$delivery) throw new \Exception('Delivery not found', 404);


        if ($type == 'unloading') {
            // Multi Unloading Pool

            $deliveryDetail = LoadingDetail::with('destinationUnloading')->find($loading_detail_id);
            if (!$deliveryDetail) throw new \Exception('Loading Detail not found', 404);

            $pool = $deliveryDetail->destinationUnloading;
            if (!$pool) throw new \Exception("Delivery not have $type pool", 404);
        } else {
            // Single Unloading Pool
            $pool = $delivery->deliveryPools()->where('pool_type', $type)->first();
            if (!$pool) throw new \Exception("Delivery not have $type pool", 404);
        }

        $questions = TraillerTitleQuestion::all();

        // Static data for loading pool
        $latitude = $pool->locationPool->latitude;
        $longitude = $pool->locationPool->longitude;

        $deliveryTrailerCheck = $pool->deliveryTrailerCheck;
        // if pool not have delivery_trailer_check, create new delivery_trailer_check
        if (!$deliveryTrailerCheck) {
            $deliveryTrailerCheck = $pool->deliveryTrailerCheck()->create([
                'delivery_id' => $delivery->id,
                'pool_id' => $pool->id,
                'created_by' => $user->id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'upload_status' => true,
                'checked_date' => now(),
            ]);
        }

        foreach ($questions as $question) {
            $note = $inputs[$question->field_name]['note'] ?? null;

            if ($request->hasFile($question->field_name . '.image_1')) {
                $image1 = $fileService->uploadFile($request->file($question->field_name . '.image_1'), "trailer-check/delivery/$question->field_name");
            } else {
                $image1 = null;
            }

            if ($request->hasFile($question->field_name . '.image_2')) {
                $image2 = $fileService->uploadFile($request->file($question->field_name . '.image_2'), "trailer-check/delivery/$question->field_name");
            } else {
                $image2 = null;
            }

            $deliveryTrailerQuestion = DeliveryTrailerCheckQuestion::create([
                'delivery_trailer_check_id' => $deliveryTrailerCheck->id,
                'trailer_title_question_id' => $question->id,
                'note' => $note,
                'image_1_path' => $image1,
                'image_2_path' => $image2,
            ]);

            foreach ($question->traillerQuestions as $traillerQuestion) {
                $answer = $inputs[$question->field_name][$traillerQuestion['field_name']]['answer'];
                $choice = TraillerQuestionChoice::find($answer);

                // check if answer is not exist
                if (!$traillerQuestion) {
                    throw new \Exception("Answer not found", 1);
                }

                if ($request->hasFile($question->field_name . '.' . $traillerQuestion['field_name'] . '.image_1')) {
                    $image1 = $fileService->uploadFile($request->file($question->field_name . '.' . $traillerQuestion['field_name'] . '.image_1'), "trailer-check/delivery/$question->field_name/$traillerQuestion->field_name");
                } else {
                    $image1 = null;
                }

                if ($request->hasFile($question->field_name . '.' . $traillerQuestion['field_name'] . '.image_2')) {
                    $image2 = $fileService->uploadFile($request->file($question->field_name . '.' . $traillerQuestion['field_name'] . '.image_2'), "trailer-check/delivery/$question->field_name/$traillerQuestion->field_name");
                } else {
                    $image2 = null;
                }

                DeliveryTrailerCheckAnswer::create([
                    'delivery_trailer_check_question_id' => $deliveryTrailerQuestion->id,
                    'trailer_question_id' => $traillerQuestion->id,
                    'trailer_question_choice_id' => $choice->id,
                    'image_1_path' => $image1,
                    'image_2_path' => $image2,
                ]);
            }
        }

        // update status_pool to true
        DeliveryPool::where('id', $pool->id)->update(['status_pool' => true, 'checked_date' => now()]);

        $this->emailService->sendWAC($deliveryTrailerCheck->id, $delivery->id, $pool->id);
        return $deliveryTrailerCheck;
    }
}
