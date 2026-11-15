@php($stats = \App\Support\Stats::public())
@php($c = config('hhw.contact'))
<x-layouts.app title="Over ons">
    <x-page-header eyebrow="Onze missie" title="Lokaal talent laten bijdragen aan de lokale samenleving"
        intro="Hardinxveld-Giessendam zit vol vakmensen, doeners en denkers. Heel Hardinxveld Werkt zorgt dat dat talent hier aan de slag kan, bij het bedrijf om de hoek, de vereniging in de buurt of de zorg in het dorp." />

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
                <p class="mt-2 max-w-xl text-ink-600">Werkgever, vereniging of gewoon iemand met tijd en talent? Loop binnen op {{ $c['street'] }} ({{ $c['walk_in'] }}) of plaats direct een vacature.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('employer.register') }}" class="btn-primary">Plaats een vacature</a>
                <a href="mailto:{{ $c['email'] }}" class="btn-secondary">Neem contact op</a>
            </div>
        </div>
    </section>
</x-layouts.app>
