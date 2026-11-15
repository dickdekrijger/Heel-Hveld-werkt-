<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification implements ShouldQueue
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
        $message = (new MailMessage)
            ->subject("Update over je sollicitatie: {$vacancy->title}")
            ->greeting("Hoi {$this->application->name},");

        return match ($this->application->status) {
            ApplicationStatus::Invited => $message
                ->line("{$vacancy->company->name} wil graag kennismaken naar aanleiding van je sollicitatie op **{$vacancy->title}**.")
                ->line('Het bedrijf neemt contact met je op om een afspraak te maken.'),
            ApplicationStatus::Rejected => $message
                ->line("{$vacancy->company->name} heeft besloten niet verder te gaan met je sollicitatie op **{$vacancy->title}**.")
                ->line('Jammer! Er komen geregeld nieuwe vacatures in het dorp bij.')
                ->action('Bekijk alle vacatures', route('vacancies.index')),
            ApplicationStatus::Hired => $message
                ->line("Gefeliciteerd! Je bent aangenomen als **{$vacancy->title}** bij {$vacancy->company->name}."),
            default => $message->line("De status van je sollicitatie is gewijzigd naar: {$this->application->status->label()}."),
        };
    }
}
