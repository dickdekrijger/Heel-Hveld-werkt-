@php
    $site = $invoice->site;
    $company = $invoice->company;
    $color = $site?->brandColor() ?? '#d20929';
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<title>Factuur {{ $invoice->displayNumber() }}</title>
<style>
    @page { margin: 36px 42px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1c1b19; }
    h1 { font-size: 22px; margin: 0 0 4px; }
    .muted { color: #6b6a66; }
    .bar { height: 5px; background: {{ $color }}; margin-bottom: 24px; }
    table { width: 100%; border-collapse: collapse; }
    .meta td { padding: 2px 0; vertical-align: top; }
    .lines { margin-top: 28px; }
    .lines th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .05em; color: #6b6a66; border-bottom: 1px solid #ccc; padding: 6px 4px; }
    .lines td { padding: 8px 4px; border-bottom: 1px solid #eee; }
    .num { text-align: right; white-space: nowrap; }
    .totals { margin-top: 12px; width: 45%; margin-left: 55%; }
    .totals td { padding: 4px; }
    .totals .grand td { font-size: 13px; font-weight: bold; border-top: 2px solid #1c1b19; }
    .stamp { display: inline-block; padding: 3px 8px; border: 1px solid {{ $color }}; color: {{ $color }}; font-weight: bold; font-size: 9px; text-transform: uppercase; }
    .foot { position: fixed; bottom: 0; left: 0; right: 0; font-size: 8.5px; color: #6b6a66; border-top: 1px solid #eee; padding-top: 6px; }
</style>
</head>
<body>
<div class="bar"></div>
<table class="meta">
    <tr>
        <td style="width:55%">
            <h1>{{ $invoice->isCreditNote() ? 'Creditfactuur' : 'Factuur' }}</h1>
            <div class="muted">{{ $site?->name }}</div>
            @if ($invoice->status->value === 'concept')<p><span class="stamp">Concept</span></p>@endif
            <p style="margin-top:18px">
                <strong>{{ $company->name }}</strong><br>
                {{ $company->billing_street ?: $company->address }}<br>
                {{ $company->billing_postcode ?: $company->postcode }} {{ $company->billing_city ?: $company->city }}<br>
                @if ($company->kvk_number)KvK {{ $company->kvk_number }}@endif
            </p>
        </td>
        <td style="width:45%">
            <strong>{{ $seller['name'] }}</strong><br>
            <span class="muted">{{ $seller['address'] }}</span><br>
            @if ($seller['kvk'])KvK {{ $seller['kvk'] }}<br>@endif
            @if ($seller['vat_number'])Btw {{ $seller['vat_number'] }}<br>@endif
            @if ($seller['iban'])IBAN {{ $seller['iban'] }}<br>@endif
            <table style="margin-top:14px">
                <tr><td class="muted">Factuurnummer</td><td class="num">{{ $invoice->displayNumber() }}</td></tr>
                <tr><td class="muted">Factuurdatum</td><td class="num">{{ $invoice->invoice_date->format('d-m-Y') }}</td></tr>
                <tr><td class="muted">Vervaldatum</td><td class="num">{{ $invoice->due_date->format('d-m-Y') }}</td></tr>
                @if ($invoice->periodLabel())<tr><td class="muted">Periode</td><td class="num">{{ $invoice->periodLabel() }}</td></tr>@endif
                @if ($invoice->creditedInvoice)<tr><td class="muted">Crediteert</td><td class="num">{{ $invoice->creditedInvoice->number }}</td></tr>@endif
            </table>
        </td>
    </tr>
</table>

<table class="lines">
    <thead><tr><th>Omschrijving</th><th class="num">Aantal</th><th class="num">Prijs</th><th class="num">Btw</th><th class="num">Bedrag</th></tr></thead>
    <tbody>
    @foreach ($invoice->lines as $line)
        <tr>
            <td>{{ $line->description }}</td>
            <td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2, ',', '.'), '0'), ',') }}</td>
            <td class="num">{{ $invoice->money($line->unit_price) }}</td>
            <td class="num">{{ rtrim(rtrim(number_format($line->vat_rate, 1, ',', ''), '0'), ',') }}%</td>
            <td class="num">{{ $invoice->money($line->amount()) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td class="muted">Subtotaal</td><td class="num">{{ $invoice->money($invoice->subtotal) }}</td></tr>
    <tr><td class="muted">Btw</td><td class="num">{{ $invoice->money($invoice->vat) }}</td></tr>
    <tr class="grand"><td>Totaal</td><td class="num">{{ $invoice->money($invoice->total) }}</td></tr>
</table>

@if ($invoice->notes)<p style="margin-top:24px">{!! nl2br(e($invoice->notes)) !!}</p>@endif

@unless ($invoice->isCreditNote())
<p style="margin-top:24px">Graag het totaalbedrag vóór {{ $invoice->due_date->format('d-m-Y') }} overmaken{{ $seller['iban'] ? ' naar '.$seller['iban'].' t.n.v. '.$seller['name'] : '' }}, onder vermelding van factuurnummer {{ $invoice->displayNumber() }}.</p>
@endunless

<div class="foot">{{ $seller['name'] }} · {{ $seller['address'] }} · {{ $seller['email'] }}</div>
</body>
</html>
