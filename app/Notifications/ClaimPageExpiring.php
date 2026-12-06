<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Herinnering: de pagina die wij voor een bedrijf klaarzetten, verdwijnt binnenkort.
 * Bewust eerlijk: het bedrijf heeft niets besteld en zit nergens aan vast.
 */
class ClaimPageExpiring extends Notification implements ShouldQueue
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
        $days = $this->company->claimDaysLeft();
        $date = $this->company->claim_expires_at->translatedFormat('j F');
        $optOut = URL::signedRoute('employer.opt-out', ['company' => $this->company->id]);

        return (new MailMessage)
            ->from($site->mailFromAddress(), $site->name)
            ->subject("Je pagina op {$site->name} verdwijnt over {$days} ".($days === 1 ? 'dag' : 'dagen'))
            ->greeting('Goedendag,')
            ->line("Op {$site->name}, het vacatureplatform van {$site->municipality}, hebben we zelf een pagina voor {$this->company->name} klaargezet. Je hebt niets besteld en zit nergens aan vast.")
            ->line("Neem je de pagina niet over, dan halen we hem op {$date} weg.")
            ->line('Wil je hem houden? Overnemen is gratis. Stages en vrijwilligerswerk plaats je altijd gratis; voor betaalde vacatures kies je pas een pakket als je dat wilt.')
            ->action('Pagina overnemen', $this->company->claimUrl())
            ->line("Liever niet? [Haal de pagina nu weg]({$this->company->removeUrl()}).")
            ->salutation("Groet,\n{$site->name}")
            ->line("Geen mail meer van ons? [Meld je af]({$optOut}).");
    }
}
