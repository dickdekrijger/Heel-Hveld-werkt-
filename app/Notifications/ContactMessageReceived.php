<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactMessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ContactMessage $message) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = $this->message;

        return (new MailMessage)
            ->subject("Nieuw bericht ({$m->sourceLabel()}) van {$m->name}")
            ->replyTo($m->email, $m->name)
            ->line("**Naam:** {$m->name}")
            ->line('**Organisatie:** '.($m->organisation ?: '–'))
            ->line("**E-mail:** {$m->email}")
            ->line($m->message);
    }
}
