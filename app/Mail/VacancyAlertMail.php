<?php

namespace App\Mail;

use App\Models\VacancyAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class VacancyAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public VacancyAlert $alert, public Collection $vacancies) {}

    public function envelope(): Envelope
    {
        $count = $this->vacancies->count();
        $sector = $this->alert->sector?->name;

        return new Envelope(from: new Address($this->alert->site->mailFromAddress(), $this->alert->site->name), subject: $count === 1
            ? 'Nieuwe vacature in het dorp: '.$this->vacancies->first()->title
            : "{$count} nieuwe vacatures".($sector ? " in {$sector}" : '').' in het dorp');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.vacancy-alert', with: [
            'unsubscribeUrl' => $this->alert->site->url(route('alerts.unsubscribe', $this->alert->token, false)),
            'site' => $this->alert->site,
        ]);
    }
}
