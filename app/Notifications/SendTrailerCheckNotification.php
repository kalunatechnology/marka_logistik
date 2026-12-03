<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendTrailerCheckNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $trailerCheck;
    protected $count_trouble;
    protected $questions;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($trailerCheck, $count_trouble, $questions)
    {
        $this->trailerCheck = $trailerCheck;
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
            ->subject('Pengecekan Armada' . $this->trailerCheck->trailer->plate_number . ' - ' . $this->trailerCheck->created_at->format('d-m-Y H:i'))
            ->view(
                'emails.trailerCheck.index', // Path ke view Blade
                [
                    'trailerCheck' => $this->trailerCheck,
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
