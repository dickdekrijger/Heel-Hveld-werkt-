<?php

namespace App\Notifications;

use App\Models\ParticipationOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ParticipationOfferReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ParticipationOffer $offer) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->offer;

        return (new MailMessage)
            ->subject("Aangeboden plek van {$o->name}".($o->organisation ? " ({$o->organisation})" : ''))
            ->replyTo($o->email, $o->name)
            ->line('**Soort plek:** '.($o->type?->label() ?? 'nog niet bekend'))
            ->line('**Organisatie:** '.($o->organisation ?: '–'))
            ->line("**E-mail:** {$o->email}")
            ->line($o->message)
            ->action('Open in beheer', url('/beheer/participation-offers/'.$o->id.'/edit'));
    }
}
