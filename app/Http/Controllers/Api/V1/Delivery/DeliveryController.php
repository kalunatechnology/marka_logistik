<?php

namespace App\Http\Controllers\Api\V1\Delivery;

use App\Http\Controllers\ApiBaseController;
use App\Http\Requests\Api\V1\Delivery\PictureOperatorRequest;
use App\Http\Resources\Api\V1\Delivery\DeliveryListResource;
use App\Http\Resources\Api\V1\Delivery\DeliveryPoolResource;
use App\Http\Resources\Api\V1\Delivery\DeliveryPoolsResource;
use App\Http\Resources\SubmitDefaultResource;
use App\Services\Api\V1\Delivery\DeliveryService;
use Illuminate\Http\Request;

class DeliveryController extends ApiBaseController
{
    private $deliveryService;
    public function __construct(DeliveryService $deliveryService)
    {
        $this->deliveryService = $deliveryService;
    }

    public function getData(Request $request)
    {
        try {
            $data = $this->deliveryService->getData($request);
            $result = new DeliveryListResource($data, $request);

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getDetail()
    {
    }

    public function getDeliveryPool($deliveryId)
    {
        try {
            $data = $this->deliveryService->getDeliveryPool($deliveryId);
            $result = new DeliveryPoolsResource($data, 'Success get delivery pools');

            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function getPoolDetail($poolId)
    {
        try {
            $data = $this->deliveryService->getPool($poolId);
            $result = new DeliveryPoolResource($data, 'Success get pool detail');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function createPicturePhotoOperator(PictureOperatorRequest $request, $deliveryId)
    {
        try {
            $data = $this->deliveryService->createPictureOperator($deliveryId, $request);
            $result = new SubmitDefaultResource($data, 'Success create log picture operator');
            return $this->respond($result);
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function checkInPool(Request $request, $deliveryId, $poolId)
    {
        try {
            $poolService = new \App\Services\Deliveries\Actived\Pool\PoolService();
            $pool = $poolService->checkInPool($poolId, $request->latitude, $request->longitude);
            return $this->respond(new SubmitDefaultResource($pool, 'Check-in pool berhasil'));
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function checkOutPool(Request $request, $deliveryId, $poolId)
    {
        try {
            $poolService = new \App\Services\Deliveries\Actived\Pool\PoolService();
            $pool = $poolService->checkOutPool($poolId, $request->latitude, $request->longitude);
            return $this->respond(new SubmitDefaultResource($pool, 'Check-out pool berhasil'));
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function locationPing(Request $request, $deliveryId)
    {
        try {
            $delivery = \App\Models\Delivery::findOrFail($deliveryId);
            $points = $request->input('points', []);
            if (empty($points) && $request->filled('latitude') && $request->filled('longitude')) {
                $points = [$request->only(['latitude', 'longitude', 'speed_kmh', 'heading', 'recorded_at'])];
            }

            $created = [];
            foreach ($points as $pt) {
                if (empty($pt['latitude']) || empty($pt['longitude'])) {
                    continue;
                }
                $created[] = \App\Models\VehicleLocationLog::create([
                    'delivery_id' => $delivery->id,
                    'trailer_id' => $delivery->trailer_id,
                    'driver_id' => $delivery->driver_id,
                    'latitude' => (string) $pt['latitude'],
                    'longitude' => (string) $pt['longitude'],
                    'speed_kmh' => $pt['speed_kmh'] ?? null,
                    'heading' => $pt['heading'] ?? null,
                    'recorded_at' => $pt['recorded_at'] ?? now(),
                ]);
            }

            return $this->respond(new SubmitDefaultResource(['count' => count($created)], 'Location ping recorded'));
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }

    public function unloadingPod(Request $request, $deliveryId, $loadingDetailId)
    {
        try {
            $request->merge(['loading_detail_id' => $loadingDetailId]);
            $unloadingService = new \App\Services\Deliveries\Unloading\UnloadingService();
            $unloading = $unloadingService->create($deliveryId, $request);
            return $this->respond(new SubmitDefaultResource($unloading, 'e-POD berhasil disimpan'));
        } catch (\Exception $e) {
            return $this->exceptionError($e, $e->getMessage());
        }
    }
}
