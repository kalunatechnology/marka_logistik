<?php

namespace App\Http\Controllers\Question\Question;

use App\Actions\Options\GetTitleOptions;
use App\Http\Controllers\AdminBaseController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Questions\Question\SubmitTraillerQuestionResource;
use App\Http\Resources\Questions\Question\TraillerQuestionListResource;
use App\Services\Question\Question\TraillerQuestionService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TraillerQuestionController extends AdminBaseController
{
    /**
     * Only internal use
    */
    
    private $traillerQuestionService;
    private $getTitleOptions;
    public function __construct(
        TraillerQuestionService $traillerQuestionService,
        GetTitleOptions $getTitleOptions,
    ) {
        $this->traillerQuestionService = $traillerQuestionService;
        $this->getTitleOptions = $getTitleOptions;
    }

    public function traillerQuestionIndex()
    {
        return Inertia::render($this->source . 'questions/question/index', [
            "title" => 'Pertanyaan',
            'additional' => [
                "title_list" => $this->getTitleOptions->handle(),
            ]
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->traillerQuestionService->getData($request);


            $result = new TraillerQuestionListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(Request $request)
    {
        try {
            $data = $this->traillerQuestionService->createData($request);

            $result = new SubmitTraillerQuestionResource($data, 'Success Create Trailler Title Question');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, Request $request)
    {
        try {
            $data = $this->traillerQuestionService->updateData($id, $request);

            $result = new SubmitTraillerQuestionResource($data, 'Success Create Trailler Title Question');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->traillerQuestionService->deleteData($id);

            $result = new SubmitTraillerQuestionResource($data, 'Success Create Trailler Title Question');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
