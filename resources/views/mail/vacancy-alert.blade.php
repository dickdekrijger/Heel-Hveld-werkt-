<x-mail::message>
# Nieuw in het dorp

@foreach ($vacancies as $vacancy)
**[{{ $vacancy->title }}]({{ $site->url(route('vacancies.show', $vacancy, false)) }})**<br>
{{ $vacancy->company->name }} · {{ $vacancy->employment_type->label() }}@if ($vacancy->hoursLabel()) · {{ $vacancy->hoursLabel() }}@endif

@endforeach

<x-mail::button :url="$site->url('/vacatures')" color="primary">
Bekijk alle vacatures
</x-mail::button>

Groet,<br>
{{ $site->name }}

<small>Je ontvangt deze mail omdat je een vacature-alert hebt aangezet. [Afmelden]({{ $unsubscribeUrl }})</small>
</x-mail::message>
