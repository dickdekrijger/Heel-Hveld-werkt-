<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Application $application) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $vacancy = $this->application->vacancy;

        return (new MailMessage)
            ->subject("Je sollicitatie bij {$vacancy->company->name} is verstuurd")
            ->greeting("Hoi {$this->application->name},")
            ->line("Je sollicitatie op **{$vacancy->title}** is rechtstreeks bij {$vacancy->company->name} terechtgekomen.")
            ->line('Het bedrijf neemt zelf contact met je op.')
            ->action('Bekijk de vacature', route('vacancies.show', $vacancy))
            ->salutation('Succes! Heel Hardinxveld Werkt');
    }
}
