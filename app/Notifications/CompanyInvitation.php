<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Uitnodiging aan een (voorbereid) bedrijf om gratis mee te doen op de site van de eigen gemeente. */
class CompanyInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Company $company, public bool $test = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = $this->company->site;
        $partners = collect($site->partnerList())->take(3)->pluck('name')->implode(', ', ' en ');
        $optOut = URL::signedRoute('employer.opt-out', ['company' => $this->company->id]);

        $mail = (new MailMessage)
            ->from($site->mailFromAddress(), $site->name)
            ->subject(($this->test ? '[TEST] ' : '')."{$this->company->name}: doe mee met {$site->name}")
            ->greeting('Goedendag,')
            ->line("{$site->name} is het vacatureplatform van en voor {$site->municipality}: alle banen, bijbanen, stages en vrijwilligerswerk uit {$site->thePlace()} op één plek.");

        // Staat er een klaargezette pagina online, dan neemt het bedrijf die met één link over.
        if ($this->company->isClaimable()) {
            $mail->line("We hebben zelf alvast een pagina voor {$this->company->name} klaargezet. Je hebt niets besteld en zit nergens aan vast. Neem je hem niet over, dan halen we hem op {$this->company->claim_expires_at->translatedFormat('j F')} weg.")
                ->line('Overnemen is gratis. Stages en vrijwilligerswerk plaats je altijd gratis; voor betaalde vacatures kies je pas een pakket als je dat wilt.')
                ->action('Pagina overnemen', $this->company->claimUrl())
                ->line("Liever niet? [Haal de pagina weg]({$this->company->removeUrl()}).");
        } else {
            $mail->line("We hebben alvast een pagina voor {$this->company->name} klaargezet. Plaats je vacatures en bereik werkzoekenden die om de hoek wonen, zonder tussenpartijen.")
                ->line('Stages en vrijwilligerswerk plaats je altijd gratis.')
                ->action('Bekijk de pakketten en meld je aan', $site->url('/werkgevers/registreren'));
        }

        return $mail
            ->line("Een initiatief van {$partners}.")
            ->salutation("Groet,\n{$site->name}")
            ->line("Geen interesse? [Meld je af]({$optOut}), dan mailen we je niet meer.");
    }
}
