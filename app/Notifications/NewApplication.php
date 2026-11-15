<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewApplication extends Notification implements ShouldQueue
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
            ->subject("Nieuwe sollicitatie: {$vacancy->title}")
            ->greeting('Goed nieuws!')
            ->line("{$this->application->name} heeft gesolliciteerd op **{$vacancy->title}**.")
            ->action('Bekijk de sollicitatie', route('employer.applications.show', $this->application))
            ->line('Reageer snel: kandidaten uit de buurt waarderen een vlot antwoord.');
    }
}
