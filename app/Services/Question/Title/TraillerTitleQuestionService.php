<?php

namespace App\Services\Question\Title;

use App\Models\TraillerTitleQuestion;
use Illuminate\Support\Facades\Hash;

class TraillerTitleQuestionService
{
    public function getData($request)
    {
        $search = $request->search;

        $query = TraillerTitleQuestion::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function createData($request)
    {
        $inputs = $request->only(['name']);

        $trailler_title_question = TraillerTitleQuestion::create($inputs);

        return $trailler_title_question;
    }

    public function deleteData($id)
    {
        $trailler_title_question = TraillerTitleQuestion::findOrFail($id);
        $trailler_title_question->delete();

        return $trailler_title_question;
    }

    public function updateData($id, $request)
    {
        $trailler_title_question = TraillerTitleQuestion::findOrFail($id);

        $inputs = $request->only(['name']);
        $trailler_title_question->update($inputs);

        return $trailler_title_question;
    }
}
