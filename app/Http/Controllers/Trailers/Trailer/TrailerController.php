<?php

namespace App\Http\Controllers\Trailers\Trailer;

use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\Trailers\Trailer\CreateRequest;
use App\Http\Requests\Trailers\Trailer\UpdateRequest;
use App\Http\Resources\SubmitDefaultResource;
use App\Http\Resources\Trailers\Trailer\TrailerListResources;
use App\Http\Resources\Trailers\Trailer\TrailerResources;
use App\Models\Delivery;
use App\Services\Trailers\TrailerServices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TrailerController extends AdminBaseController
{
    private $form_path = "trailers/trailer/form";

    public function __construct(private TrailerServices $trailerServices)
    {
        $this->trailerServices = $trailerServices;

        // Index page
        $this->title = "Trailers";
        $this->path = "trailers/trailer/index";
    }

    // Render create page
    public function create()
    {
        return Inertia::render($this->source . $this->form_path, [
            "title" => 'Add Trailer',
        ]);
    }

    public function edit($id)
    {
        $data = $this->trailerServices->getById($id);
        $result = new TrailerResources($data, 'Success get trailer data');

        $delivery = Delivery::without(['driver', 'assistantDriver', 'trailer', 'logDriverCheck', 'deliveryPools', 'destinationLoading', 'destinationUnloading', 'createdBy'])->where('trailer_id', $data->id)->whereIn('status', ['on_the_way', 'assigned'])->first();

        return Inertia::render($this->source . $this->form_path, [
            "title" => 'Edit Trailer',
            "data" => $result,
            "is_working_on_delivery" => $delivery ? true : false
        ]);
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->trailerServices->getData($request);

            $result = new TrailerListResources($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createData(CreateRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->trailerServices->createData($request);
            $result = new SubmitDefaultResource($data, 'Success Create Trailer');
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
            $data = $this->trailerServices->updateData($request, $id);
            $result = new SubmitDefaultResource($data, 'Success Update Trailer');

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
            $data = $this->trailerServices->deleteData($id);
            $result = new SubmitDefaultResource($data, 'Success Delete Trailer');

            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
