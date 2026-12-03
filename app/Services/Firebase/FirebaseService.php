<?php

namespace App\Services\Firebase;

class FirebaseService
{
    public function pushNotification($fcm_token, $title, $body)
    {
        try {
            if (!app()->bound('firebase.messaging') || empty($fcm_token)) {
                return null;
            }
            $messaging = app('firebase.messaging');
            $cloudMessageClass = \Kreait\Firebase\Messaging\CloudMessage::class;
            $notificationClass = \Kreait\Firebase\Messaging\Notification::class;
            if (!class_exists($cloudMessageClass) || !class_exists($notificationClass)) {
                return null;
            }
            $message = $cloudMessageClass::withTarget('token', $fcm_token)
                ->withNotification($notificationClass::create($title, $body));
            return $messaging->send($message);
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}
