<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PushNotificationEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $fcm_token;
    public $title;
    public $body;

    public function __construct($fcm_token, $title, $body)
    {
        $this->fcm_token = $fcm_token;
        $this->title = $title;
        $this->body = $body;
    }
}
