<?php

namespace App\Services\Api\V1\Delivery;

use App\Models\Delivery;
use App\Models\DeliveryPool;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

use App\Models\LogDeliveryOperatorPool;
use App\Models\User;
use App\Services\FileServices;

class DeliveryService
{
    public function getData($request)
    {

        $status = $request->status;

        $user = auth('api')->user();

        $query = Delivery::with(['loading'])->where(function ($query) use ($user) {
            $query->where('driver_id', $user->driver->id)
                ->orWhere('assistant_driver_id', $user->driver->id);
        });

        switch ($status) {
            case 'on_the_way':
                $query->OTW();
                break;
            case 'completed':
                $query->completed();
                break;
            case 'assigned':
                $query->assigned();
                break;
            default:
                $query->completed();
                break;
        }

        return $query->get();
    }

    public function getDeliveryPool($deliveryId)
    {
        // validate deliveryId is exist && deliveryId has ben assigned to the driver
        $user = auth('api')->user();

        $delivery = Delivery::where('id', $deliveryId)->first();

        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        if ($delivery->driver_id != $user->driver->id && $delivery->assistant_driver_id != $user->driver->id) {
            throw new \Exception('You are not assigned to this delivery');
        }

        return $delivery;
    }

    public function getPool($poolId)
    {
        $pool = DeliveryPool::where('id', $poolId)->first();

        if (!$pool) {
            throw new \Exception('Pool not found');
        }

        return $pool;
    }

    public function createPictureOperator($deliveryId, $request)
    {
        $user = auth('api')->user();
        $fileService = new FileServices();
        $inputs = $request->only([
            'pool_id',
            'image',
            'image_sjkb',
            'is_another_operator',
            'name',
            'operator_id'
        ]);

        $delivery =  Delivery::where('id', $deliveryId)->OTW()->first();
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $deliveryPool = DeliveryPool::with('logDeliveryOperatorPool')
            ->where('id', $inputs['pool_id'])->first();
        if (!$deliveryPool) {
            throw new \Exception('Pool not found');
        }

        /*
        * Disable validation access for driver
        */
        // if ($delivery->driver_id != $user->driver->id) {
        //     throw new \Exception('Anda tidak memiliki akses untuk melakukan pengecekan, hanya driver !');
        // }

        // validate pool is loading & unloading
        if ($deliveryPool->pool_type != 'loading' && $deliveryPool->pool_type != 'unloading') {
            throw new \Exception('Pool is not loading or unloading');
        }

        if ($deliveryPool->logDeliveryOperatorPool) {
            throw new \Exception('Pool has been logged');
        }

        // if is_another_operator is true, then name is required
        if (!$inputs['is_another_operator']) {
            $inputs['name'] = null;

            $userOperator = User::where('id', $inputs['operator_id'])->first();
            if (!$userOperator) {
                throw new \Exception('Operator not found');
            }

            // deprecated roles use $roles = ['coordinator area loading', 'coordinator area unloading'];
            // // if role user is not coordinator
            // if (!$userOperator->hasRole('coordinator')) {
            //     throw new \Exception('User/Operator is not coordinator');
            // }
        } else {

            // check if email is exist
            $userOperator = User::where('email', $inputs['name'] . '@' . $inputs['name'] . '.com')->first();
            if ($userOperator) {
                throw new \Exception('User/Operator sudah terdaftar, gunakan nama lain!');
            }

            // create new user
            $userOperator = User::create([
                'name' => $inputs['name'],
                'email' => $inputs['name'] . '@' . $inputs['name'] . '.com',
                'password' => bcrypt('password')
            ]);

            // assign role coordinator
            $role = $deliveryPool->pool_type == 'loading' ? 'coordinator area loading' : 'coordinator area unloading';
            $userOperator->assignRole($role);

            $inputs['operator_id'] = $userOperator->id;
        }

        // upload image
        if ($request->hasFile('image')) {
            $image = $fileService->uploadFile($request->file('image'), 'delivery/log-picture-operator');
            $inputs['image'] = $image;
        }

        if ($request->hasFile('image_sjkb')) {
            $imageSjkb = $fileService->uploadFile($request->file('image_sjkb'), 'delivery/log-picture-sjkb');
            $inputs['image_sjkb'] = $imageSjkb;
        }

        LogDeliveryOperatorPool::create([
            'delivery_pool_id' => $inputs['pool_id'],
            'image' => $inputs['image'],
            'image_sjkb' => $inputs['image_sjkb'],
            'operator_id' => $inputs['operator_id']
        ]);
    }
}
