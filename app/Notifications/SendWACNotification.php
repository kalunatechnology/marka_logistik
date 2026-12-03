<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendWACNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $delivery;
    protected
        $pool;
    protected $deliveryCheck;
    protected $trailerResource;
    protected $count_trouble;
    protected $questions;


    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($delivery, $pool, $deliveryCheck, $trailerResource, $count_trouble, $questions)
    {
        $this->delivery = $delivery;
        $this->pool = $pool;
        $this->deliveryCheck = $deliveryCheck;
        $this->trailerResource = $trailerResource;
        $this->count_trouble = $count_trouble;
        $this->questions = $questions;
    }


    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Pengiriman ' . $this->delivery->delivery_number . '-' . $this->delivery->driver->name . '-' . $this->delivery->trailer->plate_number . ' telah sampai di ' . $this->pool->locationPool->name)
            ->view(
                'emails.index', // Path ke view Blade
                [
                    'delivery' => $this->delivery,  // Mengirimkan objek $delivery ke view
                    'pool' => $this->pool,          // Mengirimkan objek $pool ke view
                    'deliveryCheck' => $this->deliveryCheck,  // Mengirimkan objek $deliveryCheck ke view
                    'trailerResource' => $this->trailerResource // Mengirimkan objek $trailerResource ke view
                    ,
                    'count_trouble' => $this->count_trouble,
                    'questions' => $this->questions
                ]
            );
    }


    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
