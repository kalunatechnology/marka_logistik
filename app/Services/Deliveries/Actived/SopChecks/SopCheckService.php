<?php

namespace App\Services\Deliveries\Actived\SopChecks;

use App\Models\Delivery;
use App\Models\DeliveryCheckSop;
use App\Models\DeliveryCheckSopPeople;
use App\Models\DeliveryCheckSopQuestion;
use App\Models\DeliveryPool;
use App\Models\LoadingDetail;
use App\Models\SopParameter;
use App\Models\SopQuestion;
use PhpOffice\PhpSpreadsheet\Calculation\Logical\Boolean;

class SopCheckService
{
    public function generateQuestionParam($type)
    {
        $questions = SopQuestion::with(['sopQuestionParameters' => function ($query) use ($type) {
            $query->with('sopParameter')->where('type', $type);
        }])->get();

        $data = [];
        foreach ($questions as $question) {
            $data[] = [
                'id' => $question->id,
                'name' => $question->name,
                'field_name' => $question->field_name,
                'answerFalse' => $question->sopQuestionParameters->map(function ($item) {
                    return [
                        'id' => $item->sopParameter->id,
                        'name' => $item->sopParameter->name,
                        'field_name' => $item->sopParameter->field_name,
                    ];
                })
            ];
        }

        return $data;
    }

    public function isEdit($delivery_id)
    {
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception("Delivery not found");
        }

        $loadingPool = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'loading')->first();
        if (!$loadingPool) {
            throw new \Exception("Loading pool not found");
        }

        $deliverySop = DeliveryCheckSop::with(['deliveryCheckSopPeople'])
            ->where('checkable_type', 'DeliveryPool')
            ->where('checkable_id', $loadingPool->id)->first();

        if (!$deliverySop) {
            return false;
        }

        return true;
    }

    public function getDetail($delivery_id)
    {
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception("Delivery not found");
        }

        $loadingPool = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'loading')->first();
        if (!$loadingPool) {
            throw new \Exception("Loading pool not found");
        }

        $deliverySop = DeliveryCheckSop::with(['deliveryCheckSopPeople'])
            ->where('checkable_type', 'DeliveryPool')
            ->where('checkable_id', $loadingPool->id)->first();

        if (!$deliverySop) {
            return [
                'driver' => [],
                'assistant' => []
            ];
        }

        $data = [
            "id" => $deliverySop->id,
        ];
        $sopDriver =  $deliverySop->deliveryCheckSopPeople()->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])->where('type', 'driver')->first();
        foreach ($sopDriver->deliveryCheckSopQuestions as $question) {
            $data['driver'][$question->sopQuestion->field_name] = [
                'answer' => (bool) $question->status,
                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                    return [$item->sopParameter->field_name => (bool) $item->answer];
                })
            ];
        }

        $sopAssistant =  $deliverySop->deliveryCheckSopPeople()->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])->where('type', 'assistant')->first();
        foreach ($sopAssistant->deliveryCheckSopQuestions as $question) {
            $data['assistant'][$question->sopQuestion->field_name] = [
                'answer' => (bool) $question->status,
                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                    return [$item->sopParameter->field_name => (bool) $item->answer];
                })
            ];
        }

        return $data;
    }

    public function loadingStore($request, $delivery_id)
    {
        $request = $request->request->all();
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception("Delivery not found");
        }

        // get pool loading
        $loadingPool = DeliveryPool::where('delivery_id', $delivery_id)->where('pool_type', 'loading')->first();
        if (!$loadingPool) {
            throw new \Exception("Loading pool not found");
        }

        $deliverySop = DeliveryCheckSop::where('checkable_type', 'DeliveryPool')->where('checkable_id', $loadingPool->id)->first();
        if ($deliverySop) {
            throw new \Exception("Sudah melalukan pengecekan SOP di Loading");
        }

        $driverRequest =  $request['driver'];
        $assistantRequest =  $request['assistant'];

        $deliveryCheckSop = $loadingPool->deliveryCheckSop()->create([
            'created_by' => auth()->id(),
            'delivery_number' => $delivery->delivery_number,
            'checked_date' => now(),
            'checked_by' => auth()->id(),
        ]);


        $deliveryCheckSopPeopleDriver = DeliveryCheckSopPeople::create([
            'delivery_check_sop_id' => $deliveryCheckSop->id,
            'type' => 'driver',
            'driver_id' => $delivery->driver_id,
        ]);

        $deliveryCheckSopPeopleAssistant = DeliveryCheckSopPeople::create([
            'delivery_check_sop_id' => $deliveryCheckSop->id,
            'type' => 'assistant',
            'driver_id' => $delivery->assistant_driver_id,
        ]);

        $sopQuestion = SopQuestion::all();
        $sopParams = SopParameter::all();

        foreach ($driverRequest as $key => $value) {
            $deliveryCheckSopQuestionDriver = DeliveryCheckSopQuestion::create([
                'delivery_check_sop_people_id' => $deliveryCheckSopPeopleDriver->id,
                'sop_question_id' => $sopQuestion->where('field_name', $key)->first()->id,
                'status' => (bool) $value['answer'], // as answer
            ]);

            // check if $value have answerFalse
            if (isset($value['answerFalse'])) {
                foreach ($value['answerFalse'] as $key2 => $answerFalse) {
                    $deliveryCheckSopQuestionDriver->deliveryCheckSopAnswers()->create([
                        'sop_parameter_id' => $sopParams->where('field_name', $key2)->first()->id,
                        'answer' => $answerFalse,
                    ]);
                }
            }
        }

        foreach ($assistantRequest as $key => $value) {
            $deliveryCheckSopQuestionAssistant = DeliveryCheckSopQuestion::create([
                'delivery_check_sop_people_id' => $deliveryCheckSopPeopleAssistant->id,
                'sop_question_id' => $sopQuestion->where('field_name', $key)->first()->id,
                'status' => (bool) $value['answer'], // as answer
            ]);

            if (isset($value['answerFalse'])) {
                foreach ($value['answerFalse'] as $key2 => $answerFalse) {
                    $deliveryCheckSopQuestionAssistant->deliveryCheckSopAnswers()->create([
                        'sop_parameter_id' => $sopParams->where('field_name', $key2)->first()->id,
                        'answer' => $answerFalse,
                    ]);
                }
            }
        }

        return $deliveryCheckSop;
    }

    public function update($request, $delivery_id, $delivey_check_sop_id)
    {
        $request = $request->request->all();
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception("Delivery not found");
        }

        $deliveryCheckSop = DeliveryCheckSop::with([
            'deliveryCheckSopPeople',
            'deliveryCheckSopPeople.deliveryCheckSopQuestions',
            'deliveryCheckSopPeople.deliveryCheckSopQuestions.deliveryCheckSopAnswers'
        ])->find($delivey_check_sop_id);
        if (!$deliveryCheckSop) {
            throw new \Exception("Delivery Check SOP not found");
        }

        $driverRequest =  $request['driver'];
        $assistantRequest =  $request['assistant'];

        $deliveryCheckSop->update([
            'created_by' => auth()->id(),
            'delivery_number' => $delivery->delivery_number,
            'checked_date' => now(),
            'checked_by' => auth()->id(),
        ]);


        $deliveryCheckSopPeopleDriver = $deliveryCheckSop->deliveryCheckSopPeople()->where('type', 'driver')->first();
        if (!$deliveryCheckSopPeopleDriver) {
            throw new \Exception("Driver not found");
        }
        $deliveryCheckSopPeopleAssistant = $deliveryCheckSop->deliveryCheckSopPeople()->where('type', 'assistant')->first();
        if (!$deliveryCheckSopPeopleAssistant) {
            throw new \Exception("Assistant not found");
        }

        $sopQuestion = SopQuestion::all();
        $sopParams = SopParameter::all();

        // reset question & answer
        $deliveryCheckSopPeopleDriver->deliveryCheckSopQuestions()->delete();
        $deliveryCheckSopPeopleAssistant->deliveryCheckSopQuestions()->delete();

        foreach ($driverRequest as $key => $value) {
            $deliveryCheckSopQuestionDriver = DeliveryCheckSopQuestion::create([
                'delivery_check_sop_people_id' => $deliveryCheckSopPeopleDriver->id,
                'sop_question_id' => $sopQuestion->where('field_name', $key)->first()->id,
                'status' => (bool) $value['answer'], // as answer
            ]);

            // check if $value have answerFalse
            if (isset($value['answerFalse'])) {
                foreach ($value['answerFalse'] as $key2 => $answerFalse) {
                    $deliveryCheckSopQuestionDriver->deliveryCheckSopAnswers()->create([
                        'sop_parameter_id' => $sopParams->where('field_name', $key2)->first()->id,
                        'answer' => $answerFalse,
                    ]);
                }
            }
        }

        foreach ($assistantRequest as $key => $value) {
            $deliveryCheckSopQuestionAssistant = DeliveryCheckSopQuestion::create([
                'delivery_check_sop_people_id' => $deliveryCheckSopPeopleAssistant->id,
                'sop_question_id' => $sopQuestion->where('field_name', $key)->first()->id,
                'status' => (bool) $value['answer'], // as answer
            ]);

            if (isset($value['answerFalse'])) {
                foreach ($value['answerFalse'] as $key2 => $answerFalse) {
                    $deliveryCheckSopQuestionAssistant->deliveryCheckSopAnswers()->create([
                        'sop_parameter_id' => $sopParams->where('field_name', $key2)->first()->id,
                        'answer' => $answerFalse,
                    ]);
                }
            }
        }

        return $deliveryCheckSop;
    }

    public function isEditUnload($delivery, $loadingDetail)
    {
        $unloadingPool = $loadingDetail->destinationUnloading;
        if (!$unloadingPool) {
            throw new \Exception("Unloading pool not found");
        }

        $deliverySop = DeliveryCheckSop::with('deliveryCheckSopPeople')
            ->where('checkable_type', 'DeliveryPool')
            ->where('checkable_id', $unloadingPool->id)->first();

        if (!$deliverySop) {
            return false;
        }

        return true;
    }

    public function getDetailUnload($delivery, $loadingDetail)
    {
        $unloadingPool = $loadingDetail->destinationUnloading;
        if (!$unloadingPool) {
            throw new \Exception("Unloading pool not found");
        }

        $deliverySop = DeliveryCheckSop::with('deliveryCheckSopPeople')
            ->where('checkable_type', 'DeliveryPool')
            ->where('checkable_id', $unloadingPool->id)->first();

        if (!$deliverySop) {
            return [
                'driver' => [],
                'assistant' => []
            ];
        }

        $data = [
            "id" => $deliverySop->id,
        ];
        $sopDriver =  $deliverySop->deliveryCheckSopPeople()->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])->where('type', 'driver')->first();
        foreach ($sopDriver->deliveryCheckSopQuestions as $question) {
            $data['driver'][$question->sopQuestion->field_name] = [
                'answer' => (bool) $question->status,
                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                    return [$item->sopParameter->field_name => (bool) $item->answer];
                })
            ];
        }

        $sopAssistant =  $deliverySop->deliveryCheckSopPeople()->with(['deliveryCheckSopQuestions', 'deliveryCheckSopQuestions.deliveryCheckSopAnswers'])->where('type', 'assistant')->first();
        foreach ($sopAssistant->deliveryCheckSopQuestions as $question) {
            $data['assistant'][$question->sopQuestion->field_name] = [
                'answer' => (bool) $question->status,
                'answerFalse' => $question->deliveryCheckSopAnswers->mapWithKeys(function ($item) {
                    return [$item->sopParameter->field_name => (bool) $item->answer];
                })
            ];
        }

        return $data;
    }

    public function unloadingStore($request, $delivery_id, $loading_detail_id)
    {
        $request = $request->request->all();
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception("Delivery not found");
        }

        $loadingDetail = LoadingDetail::with('destinationUnloading')->find($loading_detail_id);
        if (!$loadingDetail) throw new \Exception('Loading detail not found', 404);

        // get pool unloading
        $unloadingPool = $loadingDetail->destinationUnloading;
        if (!$unloadingPool) {
            throw new \Exception("Unloading pool not found");
        }

        $deliverySop = DeliveryCheckSop::where('checkable_type', 'DeliveryPool')
            ->where('checkable_id', $unloadingPool->id)->first();
        if ($deliverySop) {
            throw new \Exception("Sudah melalukan pengecekan SOP di Unloading ini");
        }

        $driverRequest =  $request['driver'];
        $assistantRequest =  $request['assistant'];

        $deliveryCheckSop = $unloadingPool->deliveryCheckSop()->create([
            'created_by' => auth()->id(),
            'delivery_number' => $delivery->delivery_number,
            'checked_date' => now(),
            'checked_by' => auth()->id(),
        ]);


        $deliveryCheckSopPeopleDriver = DeliveryCheckSopPeople::create([
            'delivery_check_sop_id' => $deliveryCheckSop->id,
            'type' => 'driver',
            'driver_id' => $delivery->driver_id,
        ]);

        $deliveryCheckSopPeopleAssistant = DeliveryCheckSopPeople::create([
            'delivery_check_sop_id' => $deliveryCheckSop->id,
            'type' => 'assistant',
            'driver_id' => $delivery->assistant_driver_id,
        ]);

        $sopQuestion = SopQuestion::all();
        $sopParams = SopParameter::all();

        foreach ($driverRequest as $key => $value) {
            $deliveryCheckSopQuestionDriver = DeliveryCheckSopQuestion::create([
                'delivery_check_sop_people_id' => $deliveryCheckSopPeopleDriver->id,
                'sop_question_id' => $sopQuestion->where('field_name', $key)->first()->id,
                'status' => (bool) $value['answer'], // as answer
            ]);

            // check if $value have answerFalse
            if (isset($value['answerFalse'])) {
                foreach ($value['answerFalse'] as $key2 => $answerFalse) {
                    $deliveryCheckSopQuestionDriver->deliveryCheckSopAnswers()->create([
                        'sop_parameter_id' => $sopParams->where('field_name', $key2)->first()->id,
                        'answer' => $answerFalse,
                    ]);
                }
            }
        }

        foreach ($assistantRequest as $key => $value) {
            $deliveryCheckSopQuestionAssistant = DeliveryCheckSopQuestion::create([
                'delivery_check_sop_people_id' => $deliveryCheckSopPeopleAssistant->id,
                'sop_question_id' => $sopQuestion->where('field_name', $key)->first()->id,
                'status' => (bool) $value['answer'], // as answer
            ]);

            if (isset($value['answerFalse'])) {
                foreach ($value['answerFalse'] as $key2 => $answerFalse) {
                    $deliveryCheckSopQuestionAssistant->deliveryCheckSopAnswers()->create([
                        'sop_parameter_id' => $sopParams->where('field_name', $key2)->first()->id,
                        'answer' => $answerFalse,
                    ]);
                }
            }
        }

        return $deliveryCheckSop;
    }
}
