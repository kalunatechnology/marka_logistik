<?php


namespace App\Http\Controllers\UnitEquipment;
use App\Http\Controllers\AdminBaseController;
use App\Http\Requests\UnitEquipment\CreateCarUnitEquipmentRequest;
use App\Http\Requests\UnitEquipment\UpdateCarUnitEquipmentRequest;
use App\Http\Resources\SubmitDefaultResource;
use App\Http\Resources\UnitEquipment\UnitEquipmentListResource;
use App\Services\UnitEquipment\CarUnitEquipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;


class CarUnitEquipmentController extends AdminBaseController
{
    /**
     * Only internal use
    */

    private $form_path = "carUnitEquipment/Form";
   

    public function __construct(
        CarUnitEquipmentService $carUnitEquipmentService)
    {
        $this->carUnitEquipmentService = $carUnitEquipmentService;
        $this->title="Car Unit Equipment";
        // $this->path = "carUnitEquipment/Index";
    }

    public function carUnitEquipmentIndex()
    {
        return Inertia::render($this->source . 'unitequipment/Index', [

            "title" => 'Car Unit Equipment',
           
        ]);
    }

  
    public function getData(Request $request){
        try {
            $data = $this->carUnitEquipmentService->getData($request);
            $result = new UnitEquipmentListResource($data);
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e->getMessage());
            
        }

        
    }

   

    public function edit($id){
        $data = $this->carUnitEquipmentService->getById($id);
        $result = new CarUnitEquipmentResource($data, 'Success get unit equipment data');

        return Inertia::render(
            $this->source . $this->form_path, [
                "title"=> "Edit Car Unit Equipment",
                "data"=>$result
            ]
        );
    }


    public function createData(CreateCarUnitEquipmentRequest $request){
        try {
            DB::beginTransaction();
            $data = $this->carUnitEquipmentService->createData($request);

            $result = new SubmitDefaultResource($data, 'Success create unit equipment data');

            DB::commit();
            return $this->respond($result);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e->getMessage());
          
        }
    }


    public function updateData(UpdateCarUnitEquipmentRequest $request ,$id){
        try {
            DB::beginTransaction();
            $data = $this->carUnitEquipmentService->updateData($request, $id);

            $result = new SubmitDefaultResource($data, 'Success update car unit equipment data');
            DB::commit();
            return $this->respond($result);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e->getMessage());
            //throw $th;
        }
    }

    public function deleteData($id){
        try {
            DB::beginTransaction();
            $data = $this->carUnitEquipmentService->deleteData($id);

            $result = new SubmitDefaultResource($data, 'Success delete car unit equipment');

            DB::commit();
            return $this->respond($result);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->exceptionError($e->getMessage());
            //throw $th;
        }
    }
}
