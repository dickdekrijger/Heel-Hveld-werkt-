<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aangevraagd via de klaargezette pagina: links om de pagina over te nemen of weg te halen. */
class ClaimLink extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Company $company) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = $this->company->site;

        return (new MailMessage)
            ->from($site->mailFromAddress(), $site->name)
            ->subject("Je link voor {$this->company->name} op {$site->name}")
            ->greeting('Goedendag,')
            ->line("Via de pagina van {$this->company->name} op {$site->name} is een link aangevraagd. Met de knop hieronder neem je de pagina over: je kiest een wachtwoord en kunt meteen vacatures klaarzetten.")
            ->action('Pagina overnemen', $this->company->claimUrl())
            ->line("Wil je de pagina liever niet? [Haal hem weg]({$this->company->removeUrl()}), dan benaderen we je niet meer.")
            ->line('Heb je deze link niet zelf aangevraagd? Dan kun je deze mail negeren.')
            ->salutation("Groet,\n{$site->name}");
    }
}
