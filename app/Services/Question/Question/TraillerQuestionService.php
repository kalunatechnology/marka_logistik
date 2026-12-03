<?php

namespace App\Services\Question\Question;

use App\Models\TraillerQuestion;
use App\Models\TraillerQuestionChoice;
use Illuminate\Support\Facades\Hash;

class TraillerQuestionService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = TraillerQuestion::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('question', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function createData($request)
    {
        $inputs = $request->only(['question', 'trailler_title_question_id']);

        $trailler_question = TraillerQuestion::create($inputs);
        TraillerQuestionChoice::create([
            'trailler_question_id' => $trailler_question->id,
            'text' => $request->true_choice,
            'value' => 1,

        ]);
        TraillerQuestionChoice::create([
            'trailler_question_id' => $trailler_question->id,
            'text' => $request->false_choice,
            'value' => 0,

        ]);
        return $trailler_question;
    }

    public function deleteData($id)
    {
        $trailler_question = TraillerQuestion::findOrFail($id);
        $trailler_question->delete();

        return $trailler_question;
    }

    public function updateData($id, $request)
    {
        $trailler_question = TraillerQuestion::findOrFail($id);

        $inputs = $request->only(['question', 'trailler_title_question_id']);
        $trailler_question->update($inputs);

        return $trailler_question;
    }
}
