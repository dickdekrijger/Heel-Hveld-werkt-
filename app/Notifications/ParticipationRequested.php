<?php

namespace App\Notifications;

use App\Models\ParticipationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ParticipationRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ParticipationRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request;

        return (new MailMessage)
            ->subject("Nieuwe aanvraag {$r->type->label()} van {$r->name}")
            ->line("**Soort plek:** {$r->type->label()}")
            ->line("**Naam:** {$r->name}")
            ->line('**Telefoon:** '.($r->phone ?: '–'))
            ->line('**E-mail:** '.($r->email ?: '–'))
            ->line('**Uren per week:** '.($r->hours_per_week ?: '–'))
            ->line('**Goed in / lijkt leuk:** '.($r->interests ?: '–'))
            ->action('Open in beheer', url('/beheer/participation-requests'));
    }
}
