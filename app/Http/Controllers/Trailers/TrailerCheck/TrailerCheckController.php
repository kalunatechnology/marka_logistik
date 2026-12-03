<?php

namespace App\Http\Controllers\Trailers\TrailerCheck;

use App\Actions\Options\GetTrailerOptions as OptionsGetTrailerOptions;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Trailers\TrailerCheck\CreateRequest;
use App\Http\Requests\Trailers\TrailerCheck\UpdateRequest;
use App\Http\Resources\SubmitDefaultResource;
use App\Http\Resources\Trailers\TrailerChecks\DetailTrailerCheckResource;
use App\Http\Resources\Trailers\TrailerChecks\GetTrailerCheckQuestionList;
use App\Http\Resources\Trailers\TrailerChecks\TrailerCheckListResource;
use App\Models\TraillerTitleQuestion;
use App\Services\Trailers\TrailerCheckService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TrailerCheckController extends AdminBaseController
{
    private $trailerCheckService;

    private $getTrailerOptions;

    public function __construct(TrailerCheckService $trailerCheckService, OptionsGetTrailerOptions $getTrailerOptions)
    {
        $this->trailerCheckService = $trailerCheckService;
        $this->getTrailerOptions = $getTrailerOptions;
    }

    public function trailerCheckIndex()
    {
        return Inertia::render($this->source . 'trailers/trailer_checks/index', [
            'title' => 'Check Trailer',
        ]);
    }

    public function trailerCheckCreate()
    {

        return Inertia::render($this->source . 'trailers/trailer_checks/form', [
            'title' => 'Create Check Trailer',
            'additional' => [
                'trailer_list' => $this->getTrailerOptions->handle(),
            ],
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->trailerCheckService->getData($request);
            $result = new TrailerCheckListResource($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function detail($id)
    {
        $data = $this->trailerCheckService->getById($id);
        $result = new DetailTrailerCheckResource($data, 'Detail Trailer Check');

        return Inertia::render($this->source . 'trailers/trailer_checks/detail', [
            'title' => 'Detail Trailer Check',
            'data' => $result,
        ]);
    }

    public function edit($id)
    {
        $data = $this->trailerCheckService->getById($id);
        $result = new DetailTrailerCheckResource($data, 'Detail Trailer Check');

        // return $result;

        return Inertia::render($this->source . 'trailers/trailer_checks/form', [
            'title' => 'Edit Trailer Check',
            'data' => $result,
            'additional' => [
                'trailer_list' => $this->getTrailerOptions->handle(),
            ],
        ]);
    }

    public function getQuestionData(Request $request)
    {
        try {
            // $data = $this->trailerCheckService->getQuestionData($request);

            $data = TraillerTitleQuestion::all();
            $result = new GetTrailerCheckQuestionList($data);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerCheckService->createData($request);

            $result = new SubmitDefaultResource($data, 'Trailer Check Created');

            DB::commit();

            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function updateData(UpdateRequest $request, $id)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerCheckService->updateData($request, $id);

            $result = new SubmitDefaultResource($data, 'Trailer Check Updated');

            DB::commit();

            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function deleteData($id)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerCheckService->deleteData($id);

            $result = new SubmitDefaultResource($data, 'Trailer Check Deleted');

            DB::commit();

            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
