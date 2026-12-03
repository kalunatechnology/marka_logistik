<?php

namespace App\Http\Controllers\Question\Title;

use App\Http\Controllers\AdminBaseController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Questions\Title\SubmitTraillerTitleQuestionResource;
use App\Http\Resources\Questions\Title\TraillerTitleQuestionListResource;
use App\Services\Question\Title\TraillerTitleQuestionService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TraillerTitleQuestionController extends AdminBaseController
{
    /**
     * Only internal use
    */
    
    private $traillerTitleQuestionService;
    public function __construct(TraillerTitleQuestionService $traillerTitleQuestionService,)
    {
        $this->traillerTitleQuestionService = $traillerTitleQuestionService;
    }

    public function traillerTitleQuestionIndex()
    {
        return Inertia::render($this->source . 'questions/title/index', [
            "title" => 'Judul Pertanyaan',
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->traillerTitleQuestionService->getData($request);


            $result = new TraillerTitleQuestionListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(Request $request)
    {
        try {
            $data = $this->traillerTitleQuestionService->createData($request);

            $result = new SubmitTraillerTitleQuestionResource($data, 'Success Create Trailler Title Question');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData($id, Request $request)
    {
        try {
            $data = $this->traillerTitleQuestionService->updateData($id, $request);

            $result = new SubmitTraillerTitleQuestionResource($data, 'Success Create Trailler Title Question');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            $data = $this->traillerTitleQuestionService->deleteData($id);

            $result = new SubmitTraillerTitleQuestionResource($data, 'Success Create Trailler Title Question');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
