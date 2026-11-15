<x-mail::message>
# Nieuw in het dorp

@foreach ($vacancies as $vacancy)
**[{{ $vacancy->title }}]({{ route('vacancies.show', $vacancy) }})**<br>
{{ $vacancy->company->name }} · {{ $vacancy->employment_type->label() }}@if ($vacancy->hoursLabel()) · {{ $vacancy->hoursLabel() }}@endif

@endforeach

<x-mail::button :url="route('vacancies.index')" color="primary">
Bekijk alle vacatures
</x-mail::button>

Groet,<br>
Heel Hardinxveld Werkt

<small>Je ontvangt deze mail omdat je een vacature-alert hebt aangezet. [Afmelden]({{ $unsubscribeUrl }})</small>
</x-mail::message>
