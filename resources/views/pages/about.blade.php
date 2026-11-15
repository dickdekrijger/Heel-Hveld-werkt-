@php($stats = \App\Support\Stats::public())
<x-layouts.app title="Over ons">
    <x-page-header eyebrow="Onze missie" title="Lokaal talent laten bijdragen aan de lokale samenleving" :intro="$site->text('about_mission')" />
    @if ($photo = $site->photoUrl('about'))
        <div class="container-page mt-10"><img src="{{ $photo }}" alt="" class="aspect-[21/9] w-full rounded-card object-cover"></div>
    @endif

    <x-partners />

    <section class="container-page mt-16">
        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="card p-6"><dt class="text-sm font-semibold text-ink-500">Open vacatures</dt><dd class="mt-1 text-4xl font-extrabold">{{ $stats['vacancies'] }}</dd></div>
            <div class="card p-6"><dt class="text-sm font-semibold text-ink-500">Aangesloten werkgevers</dt><dd class="mt-1 text-4xl font-extrabold">{{ $stats['companies'] }}</dd></div>
            <div class="card p-6"><dt class="text-sm font-semibold text-ink-500">Matches sinds de start</dt><dd class="mt-1 text-4xl font-extrabold">{{ $stats['matches'] }}</dd></div>
        </dl>
    </section>

    <section class="container-page mt-16">
        <div class="card grid gap-6 p-8 sm:grid-cols-[1fr_auto] sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold">Doe mee</h2>
                <p class="mt-2 max-w-xl text-ink-600">Werkgever, vereniging of gewoon iemand met tijd en talent? @if ($site->street)Loop binnen op {{ $site->street }}@if ($site->walk_in_hours) ({{ $site->walk_in_hours }})@endif of plaats @else Plaats @endif direct een vacature.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('employer.register') }}" class="btn-primary">Plaats een vacature</a>
                <a href="mailto:{{ $site->contactEmail() }}" class="btn-secondary">Neem contact op</a>
            </div>
        </div>
    </section>
</x-layouts.app>
