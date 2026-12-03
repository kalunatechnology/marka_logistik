<?php

namespace App\Services\Trailers;

use App\Models\TrailerCheck;
use App\Models\TrailerCheckAnswer;
use App\Models\TrailerCheckQuestion;
use App\Models\TraillerQuestionChoice;
use App\Models\TraillerTitleQuestion;
use App\Services\Deliveries\EmailService;
use App\Services\FileServices;

class TrailerCheckService
{
    protected $emailService;
    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }
    public function getData($request)
    {
        $search = $request->search;

        $query = TrailerCheck::query();

        $query->when($search, function ($q) use ($search) {
            $q->whereHas('trailer', function ($q) use ($search) {
                $q->where('plate_number', 'like', '%' . $search . '%');
            });
        })->latest();
        return $query->paginate(10);
    }

    public function getById($id)
    {
        $data = TrailerCheck::find($id);
        return $data;
    }

    public function getQuestionData()
    {
        $data = TraillerTitleQuestion::all();
        return $data;
    }

    public function createData($request)
    {
        $inputs = $request->all();
        $fileService = new FileServices();

        $questions = TraillerTitleQuestion::all();

        $trailerCheck = TrailerCheck::create([
            'trailer_id' => $inputs['trailer_id'],
            'created_by' => auth()->user()->id,
            'status' => $inputs['status'],
        ]);

        foreach ($questions as $question) {
            $note = $inputs[$question->field_name]['note'] ?? null;

            if ($request->hasFile($question->field_name . '.image')) {
                $image = $fileService->uploadFile($request->file($question->field_name . '.image'), "trailer-check/$question->field_name");
            } else {
                $image = null;
            }

            $trailerCheckQuestions  = TrailerCheckQuestion::create([
                'trailer_check_id' => $trailerCheck->id,
                'trailer_title_question_id' => $question->id,
                'note' => $note,
                'image_path' => $image,
            ]);

            foreach ($question->traillerQuestions as $traillerQuestion) {
                $answer = $inputs[$question->field_name][$traillerQuestion['field_name']]['answer'];
                $choice = TraillerQuestionChoice::find($answer);

                // check if answer is not exist
                if (!$traillerQuestion) {
                    throw new \Exception("Answer not found", 1);
                }


                if ($request->hasFile($question->field_name . '.' . $traillerQuestion['field_name'] . '.image')) {
                    $image = $fileService->uploadFile($request->file($question->field_name . '.' . $traillerQuestion['field_name'] . '.image'), "trailer-check/{$question->field_name}/{$traillerQuestion['field_name']}");
                } else {
                    $image = null;
                }

                TrailerCheckAnswer::create([
                    'trailer_check_question_id' => $trailerCheckQuestions->id,
                    'trailer_question_id' => $traillerQuestion['id'],
                    'trailer_question_choice_id' => $choice->id,
                    'image_path' => $image,
                ]);
            }
        }

        $this->emailService->sendTrailerCheckEmail($trailerCheck->id);
        return true;
    }

    public function updateData($request, $id)
    {
        $inputs = $request->all();
        // dd($inputs);
        $fileService = new FileServices();

        $trailerCheck = TrailerCheck::find($id);

        if (!$trailerCheck) {
            throw new \Exception("Trailer Check not found", 1);
        }

        $questions = TrailerCheckQuestion::where('trailer_check_id', $id)->get();

        $trailerCheck->update([
            'trailer_id' => $inputs['trailer_id'],
            'status' => $inputs['status'],
        ]);

        foreach ($questions as $question) {
            $note = $inputs[$question->trailerTitleQuestion->field_name]['note'] ?? null;

            if ($request->hasFile($question->trailerTitleQuestion->field_name . '.image')) {
                $image = $fileService->uploadFile($request->file($question->trailerTitleQuestion->field_name . '.image'), "trailer-check/{$question->trailerTitleQuestion->field_name}");
            } else {
                $image = $question->image_path;
            }

            $question->update([
                'note' => $note,
                'image_path' => $image,
            ]);

            foreach ($question->trailerCheckAnswers as $trailerCheckAnswers) {
                $answer = $inputs[$question->trailerTitleQuestion->field_name][$trailerCheckAnswers->trailerQuestion->field_name]['answer'];
                $choice = TraillerQuestionChoice::find($answer);

                // check if answer is not exist
                if (!$trailerCheckAnswers) {
                    throw new \Exception("Answer not found", 1);
                }

                if ($request->hasFile($question->trailerTitleQuestion->field_name . '.' . $trailerCheckAnswers->trailerQuestion->field_name . '.image')) {
                    $image = $fileService->uploadFile($request->file($question->trailerTitleQuestion->field_name . '.' . $trailerCheckAnswers->trailerQuestion->field_name . '.image'), "trailer-check/{$question->trailerTitleQuestion->field_name}/{$trailerCheckAnswers->trailerQuestion->field_name}");
                } else {
                    $image = $trailerCheckAnswers->image_path;
                }

                $trailerCheckAnswers->update([
                    'trailer_question_choice_id' => $choice->id,
                    'image_path' => $image,
                ]);
            }
        }

        return true;
    }

    public function deleteData($id)
    {
        $trailerCheck = TrailerCheck::find($id);

        if (!$trailerCheck) {
            throw new \Exception("Trailer Check not found", 1);
        }

        $trailerCheck->delete();

        return true;
    }
}
