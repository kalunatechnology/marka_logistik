<?php

namespace App\Services\Deliveries\Assigned;

use App\Models\Delivery;
use App\Models\DeliveryDriverCheck;
use Carbon\Carbon;

class CheckedService
{
    public function getHealthCheck($delivery_id)
    {
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $driver = $delivery->driver;
        $assistantDriver = $delivery->assistantDriver;

        // check this driver & assistant in delivery has been check or not
        // dd($delivery->logDriverCheck);
        if ($delivery->logDriverCheck) {
            $logDriverCheck = $delivery->logDriverCheck;

            // check driver
            if ($logDriverCheck->driverCheck && $logDriverCheck->driverCheck->driver_id == $driver->id) {
                $driverCheck = $logDriverCheck->driverCheck;
            }

            // check assistant driver
            if ($logDriverCheck->assistantDriverCheck && $logDriverCheck->assistantDriverCheck->driver_id == $assistantDriver->id) {
                $assistantDriverCheck = $logDriverCheck->assistantDriverCheck;
            }
        }

        $data = [
            [
                'id' => $driver->id,
                'name' => $driver->name,
                'is_assistant' => false,
                'delivery_check' => $driverCheck ?? null,

            ], [
                'id' => $assistantDriver->id,
                'name' => $assistantDriver->name,
                'is_assistant' => true,
                'delivery_check' => $assistantDriverCheck ?? null,
            ]
        ];

        $response = [
            "meta" => [
                "message" => "Success get data",
                "status" => 200
            ],
            "data" => $data
        ];

        return $response;
    }

    public function createHealthCheck($request, $delivery_id)
    {
        $inputs =  $request->only([
            'driver_id',
            'is_assistant',
            'temperature',
            'alcohol',
            'blood_pressure_sistolik',
            'blood_pressure_diastolik',
            'responsibility',
            'note_health_check',
            'status_health'
        ]);

        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        if ($inputs['is_assistant']) {
            $assistant = $delivery->assistantDriver;
            if ($assistant->id != $inputs['driver_id']) {
                throw new \Exception('Assistant Driver not assigned for this delivery');
            }
        } else {
            $driver = $delivery->driver;
            if ($driver->id != $inputs['driver_id']) {
                throw new \Exception('Driver not assigned for this delivery');
            }
        }

        $deliveryDriverCheck = DeliveryDriverCheck::create([
            'driver_id' => $inputs['driver_id'],
            'is_assistant' => $inputs['is_assistant'],
            'temperature' => $inputs['temperature'],
            'alcohol' => $inputs['alcohol'], // bool
            'blood_pressure_sistolik' => $inputs['blood_pressure_sistolik'],
            'blood_pressure_diastolik' => $inputs['blood_pressure_diastolik'],
            'responsibility' => $inputs['responsibility'], // 1-10
            'note_health_check' => $inputs['note_health_check'],
            'status_health' => $inputs['status_health'], // bool
            'checked_by' => auth()->user()->id
        ]);

        $logDriverCheck = $delivery->logDriverCheck;
        if (!$logDriverCheck) {
            if ($inputs['status_health']) {
                if ($inputs['is_assistant']) {
                    $logDriverCheck = $delivery->logDriverCheck()->create([
                        'assistant_driver_check_id' => $deliveryDriverCheck->id
                    ]);
                } else {
                    $logDriverCheck = $delivery->logDriverCheck()->create([
                        'driver_check_id' => $deliveryDriverCheck->id
                    ]);
                }
            }
        } else {
            if ($inputs['status_health']) {
                if ($inputs['is_assistant']) {
                    $logDriverCheck->update([
                        'assistant_driver_check_id' => $deliveryDriverCheck->id
                    ]);
                } else {
                    $logDriverCheck->update([
                        'driver_check_id' => $deliveryDriverCheck->id
                    ]);
                }
            } else {
                if ($inputs['is_assistant']) {
                    $logDriverCheck->update([
                        'assistant_driver_check_id' => null
                    ]);
                } else {
                    $logDriverCheck->update([
                        'driver_check_id' => null
                    ]);
                }
            }
        }

        // assigned log driver check to delivery
        $delivery->update([
            'log_delivery_driver_check_id' => $logDriverCheck->id
        ]);


        return $deliveryDriverCheck;
    }

    public function updateHealthCheck($request, $delivery_id, $delivery_driver_check_id)
    {
        $inputs =  $request->only([
            'driver_id',
            'is_assistant',
            'temperature',
            'alcohol',
            'blood_pressure_sistolik',
            'blood_pressure_diastolik',
            'responsibility',
            'note_health_check',
            'status_health'
        ]);

        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        if ($inputs['is_assistant']) {
            $assistant = $delivery->assistantDriver;
            if ($assistant->id != $inputs['driver_id']) {
                throw new \Exception('Assistant Driver not assigned for this delivery');
            }
        } else {
            $driver = $delivery->driver;
            if ($driver->id != $inputs['driver_id']) {
                throw new \Exception('Driver not assigned for this delivery');
            }
        }


        $deliveryDriverCheck = DeliveryDriverCheck::find($delivery_driver_check_id);
        if (!$deliveryDriverCheck) {
            throw new \Exception('Delivery Driver Check not found');
        }

        $deliveryDriverCheck->update([
            'driver_id' => $inputs['driver_id'],
            'is_assistant' => $inputs['is_assistant'],
            'temperature' => $inputs['temperature'],
            'alcohol' => $inputs['alcohol'], // bool
            'blood_pressure_sistolik' => $inputs['blood_pressure_sistolik'],
            'blood_pressure_diastolik' => $inputs['blood_pressure_diastolik'],
            'responsibility' => $inputs['responsibility'], // 1-10
            'note_health_check' => $inputs['note_health_check'],
            'status_health' => $inputs['status_health'], // bool
            'checked_by' => auth()->user()->id
        ]);

        $logDriverCheck = $delivery->logDriverCheck;
        if (!$logDriverCheck) {
            if ($inputs['status_health']) {
                if ($inputs['is_assistant']) {
                    $logDriverCheck = $delivery->logDriverCheck()->create([
                        'assistant_driver_check_id' => $deliveryDriverCheck->id
                    ]);
                } else {
                    $logDriverCheck = $delivery->logDriverCheck()->create([
                        'driver_check_id' => $deliveryDriverCheck->id
                    ]);
                }
            }
        } else {
            if ($inputs['status_health']) {
                if ($inputs['is_assistant']) {
                    $logDriverCheck->update([
                        'assistant_driver_check_id' => $deliveryDriverCheck->id
                    ]);
                } else {
                    $logDriverCheck->update([
                        'driver_check_id' => $deliveryDriverCheck->id
                    ]);
                }
            } else {
                if ($inputs['is_assistant']) {
                    $logDriverCheck->update([
                        'assistant_driver_check_id' => null
                    ]);
                } else {
                    $logDriverCheck->update([
                        'driver_check_id' => null
                    ]);
                }
            }
        }

        return $deliveryDriverCheck;
    }

    public function apdCheck($request, $delivery_id, $delivery_driver_check_id)
    {
        $inputs =  $request->only([
            'driver_id',
            'is_assistant',
            'uniform',
            'glove',
            'helm',
            'shoes',
            'note_apd_check',
            'status_apd'
        ]);

        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        if ($inputs['is_assistant']) {
            $assistant = $delivery->assistantDriver;
            if ($assistant->id != $inputs['driver_id']) {
                throw new \Exception('Assistant Driver not assigned for this delivery');
            }
        } else {
            $driver = $delivery->driver;
            if ($driver->id != $inputs['driver_id']) {
                throw new \Exception('Driver not assigned for this delivery');
            }
        }

        $deliveryDriverCheck = DeliveryDriverCheck::find($delivery_driver_check_id);
        if (!$deliveryDriverCheck) {
            throw new \Exception('Delivery Driver Check not found');
        }

        if ($inputs['status_apd']) {
            $deliveryDriverCheck->update([
                'uniform' => $inputs['uniform'],
                'glove' => $inputs['glove'],
                'helm' => $inputs['helm'],
                'shoes' => $inputs['shoes'],
                'note_apd_check' => $inputs['note_apd_check'],
                'status_apd' => $inputs['status_apd'],
                'checked_by' => auth()->user()->id
            ]);
        } else {
            $deliveryDriverCheck->update([
                'uniform' => null,
                'glove' => null,
                'helm' => null,
                'shoes' => null,
                'note_apd_check' => null,
                'status_apd' => null
            ]);
        }

        return $deliveryDriverCheck;
    }

    public function otw($delivery_id)
    {
        $delivery = Delivery::find($delivery_id);
        if (!$delivery) {
            throw new \Exception('Delivery not found');
        }

        $deliveryPools = $delivery->deliveryPools;
        if (!$deliveryPools) {
            throw new \Exception('Delivery not have pool');
        }

        // find pools where pool_type is keberangkatan & updated checked_date today
        $pool = $deliveryPools->where('pool_type', 'keberangkatan')->first();
        if (!$pool) {
            throw new \Exception('Pool keberangkatan not found or not checked today');
        }

        // format date yyyy-mm-dd h:i:s
        $startDate = Carbon::now()->format('Y-m-d H:i:s');
        $pool->update([
            'checked_date' => $startDate,
            'status_pool' => true,
            'stop_status' => 'completed',
            'actual_departure_at' => $startDate,
        ]);

        $nextPool = $deliveryPools->where('order', '>', $pool->order)->sortBy('order')->first();
        if ($nextPool) {
            $nextPool->update(['stop_status' => 'en_route']);
        }

        $prevStatus = $delivery->status;
        $delivery->update([
            'status' => 'on_the_way',
            'start_date' => $startDate
        ]);

        if ($delivery->trailer) {
            $delivery->trailer->update(['operational_status' => 'on_trip']);
        }

        \App\Services\Deliveries\TrackingEventService::record(
            $delivery->id,
            'TRIP_DEPARTED',
            'Armada Berangkat (On The Way)',
            'Armada berangkat dari titik keberangkatan menuju tujuan.',
            $pool->id
        );
        \App\Services\Deliveries\TrackingEventService::recordStatusHistory('Delivery', $delivery->id, $prevStatus, 'on_the_way', $pool->location_pool_id);

        return $delivery;
    }
}
