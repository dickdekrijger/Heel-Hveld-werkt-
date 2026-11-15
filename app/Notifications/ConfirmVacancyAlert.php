<?php

namespace App\Notifications;

use App\Models\VacancyAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmVacancyAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public VacancyAlert $alert) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = $this->alert->site;

        return (new MailMessage)
            ->from($site->mailFromAddress(), $site->name)
            ->subject('Bevestig je vacature-alert')
            ->greeting('Bijna klaar!')
            ->line('Klik op de knop om je vacature-alert'.($this->alert->sector ? " voor {$this->alert->sector->name}" : '').' aan te zetten.')
            ->action('Zet mijn alert aan', $site->url(route('alerts.confirm', $this->alert->token, false)))
            ->line('Heb je dit niet zelf aangevraagd? Dan hoef je niets te doen.');
    }
}
