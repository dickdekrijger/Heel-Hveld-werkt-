<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice, public bool $reminder = false) {}

    public function envelope(): Envelope
    {
        $site = $this->invoice->site;

        return new Envelope(
            from: new Address($site?->mailFromAddress() ?? config('mail.from.address'), $site?->name ?? config('app.name')),
            subject: ($this->reminder ? 'Herinnering: ' : '').'Factuur '.$this->invoice->number.' van '.($site?->name ?? config('app.name')),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invoice', with: ['invoice' => $this->invoice, 'reminder' => $this->reminder]);
    }

    public function attachments(): array
    {
        $service = app(InvoiceService::class);

        return [
            Attachment::fromData(fn () => $service->pdf($this->invoice), $service->pdfFilename($this->invoice))->withMime('application/pdf'),
        ];
    }
}
