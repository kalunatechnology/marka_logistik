<?php

namespace App\Services\Api\V1\SOS;

use App\Models\Delivery;
use App\Models\Role;
use App\Models\SOS;
use App\Models\User;
use App\Notifications\SendEmail;
use App\Services\Firebase\FirebaseService;
use Exception;

class SOSService
{
    protected $firebaseService;
    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }
    public function createSOS($request)
    {
        $user = auth('api')->user();
        $driver = $user->driver;
        $delivery_id = $request->delivery_id;
        $delivery = Delivery::find($delivery_id);

        // Pastikan $delivery ditemukan
        if (!$delivery) {
            return new \Exception('Delivery not found');
        }

        // Pastikan $driver ditemukan
        if (!$driver) {
            return new \Exception('Driver not found');
        }

        $sos = SOS::create([
            'driver_id' => $driver->id,
            'delivery_id' => $delivery_id,
        ]);

        $users = User::whereHas('roles', function ($query) use ($user) {
            $query->where('name', 'driver');
            $query->where('id', '!=', $user->id);
        })->get();

        $subject = $driver->user->name . ' dalam keadaan emergency';
        $body = $driver->user->name . ' pada pengiriman ' . $delivery->delivery_number . ' dalam keadaan emergency' . ' menggunakan armada ' . $delivery->trailer->plate_number;

        foreach ($users as $user) {
            if ($user->fcm_token) {
                $this->firebaseService->pushNotification($user->fcm_token, $subject, $body);
            }
        }

        $role = Role::whereIn('name', ['Marka Logistik Superadmin', 'super admin', 'BSP Superadmin'])->first();
        $user_superadmin = $role ? $role->users()->get() : collect();
        foreach ($user_superadmin as $user) {
            try {
                $user->notify(new SendEmail($subject, $body));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('SOS SendEmail failed: ' . $e->getMessage());
            }
        }

        return $sos;
    }
}
