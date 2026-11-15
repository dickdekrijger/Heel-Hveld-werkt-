<x-mail::message>
# {{ $reminder ? 'Herinnering factuur' : 'Factuur' }} {{ $invoice->number }}

Beste {{ $invoice->company->name }},

@if ($reminder)
We hebben de betaling van onderstaande factuur nog niet ontvangen. De vervaldatum was {{ $invoice->due_date->format('d-m-Y') }}. Wil je het bedrag zo snel mogelijk overmaken? Heb je al betaald, dan kun je deze mail negeren.
@else
In de bijlage vind je de factuur voor je vacaturepakket op {{ $invoice->site?->name }}.
@endif

<x-mail::table>
| | |
|:--|--:|
| Factuurnummer | {{ $invoice->number }} |
@if ($invoice->periodLabel())
| Periode | {{ $invoice->periodLabel() }} |
@endif
| Totaal incl. btw | {{ $invoice->money($invoice->total) }} |
| Te betalen vóór | {{ $invoice->due_date->format('d-m-Y') }} |
</x-mail::table>

Vragen over deze factuur? Beantwoord gewoon deze mail.

Groet,<br>
{{ $invoice->site?->name }}
</x-mail::message>
