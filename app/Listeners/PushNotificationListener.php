<?php

namespace App\Listeners;

use App\Events\PushNotificationEvent;
use App\Services\Firebase\FirebaseService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class PushNotificationListener implements ShouldQueue
{
    use InteractsWithQueue;

    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    public function handle(PushNotificationEvent $event)
    {
        $this->firebaseService->pushNotification(
            $event->fcm_token,
            $event->title,
            $event->body
        );
    }
}
