<x-layouts.app>
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-ink-200 bg-white">
        <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-brand-50 blur-3xl" aria-hidden="true"></div>
        <div class="container-page relative py-14 sm:py-20">
            <p class="eyebrow">{{ $site->text('home_eyebrow') }}</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-extrabold tracking-tight text-ink-950 sm:text-6xl">@php($heading = $site->text('home_heading'))
                @if (str_contains($heading, ', '))
                    {{ \Illuminate\Support\Str::before($heading, ', ') }}, <span class="text-brand-600">{{ \Illuminate\Support\Str::after($heading, ', ') }}</span>
                @else
                    {{ $heading }}
                @endif</h1>
            <p class="mt-5 max-w-xl text-lg leading-8 text-ink-600">{{ $site->text('home_intro') }}</p>

            <form action="{{ route('vacancies.index') }}" method="GET" class="mt-8 flex max-w-2xl flex-col gap-2 rounded-card bg-white p-2 shadow-lg ring-1 ring-ink-200 sm:flex-row" role="search">
                <label for="hero-q" class="sr-only">Zoek op functie, bedrijf of trefwoord</label>
                <div class="relative flex-1">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-ink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input id="hero-q" name="q" type="search" placeholder="Functie, bedrijf of trefwoord" class="input py-3 pl-10 ring-0 focus:ring-0">
                </div>
                <button class="btn-primary px-6 py-3">Zoeken</button>
            </form>

            @if ($sectors->isNotEmpty())
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach ($sectors as $sector)
                        <a href="{{ route('vacancies.index', ['sector' => $sector->slug]) }}" class="inline-flex items-center gap-2 rounded-full bg-ink-100 px-3.5 py-1.5 text-sm font-semibold text-ink-800 transition hover:bg-brand-50 hover:text-brand-700">
                            {{ $sector->name }} <span class="rounded-full bg-white px-1.5 text-xs font-bold text-ink-600">{{ $sector->live_count }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Nieuwste vacatures --}}
    <section class="container-page mt-16">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Vers van de pers</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Nieuw in {{ $site->thePlace() }}</h2>
            </div>
            <a href="{{ route('vacancies.index') }}" class="text-sm font-bold text-brand-700 hover:text-brand-800">Alle {{ $vacancyCount }} vacatures <span aria-hidden="true">→</span></a>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($latest as $vacancy)
                <x-vacancy-card :vacancy="$vacancy" />
            @empty
                <p class="text-ink-600">Er staan op dit moment geen vacatures online. Kom snel terug!</p>
            @endforelse
        </div>
    </section>

    {{-- Kerncijfers --}}
    <section class="container-page mt-16">
        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="card p-6">
                <dt class="text-sm font-semibold text-ink-500">Open vacatures</dt>
                <dd class="mt-1 text-4xl font-extrabold text-ink-950">{{ $vacancyCount }}</dd>
            </div>
            <div class="card p-6">
                <dt class="text-sm font-semibold text-ink-500">Lokale werkgevers</dt>
                <dd class="mt-1 text-4xl font-extrabold text-ink-950">{{ $companyCount }}</dd>
            </div>
            <div class="card bg-brand-600 p-6 text-on-brand ring-brand-600">
                <dt class="text-sm font-semibold opacity-80">Herkomst</dt>
                <dd class="mt-1 text-4xl font-extrabold">100% <span class="text-base font-semibold opacity-80">uit {{ $site->municipality }}</span></dd>
            </div>
        </dl>
    </section>

    {{-- Werkgevers --}}
    @if ($companies->isNotEmpty())
        <section class="container-page mt-16">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Deze werkgevers doen al mee</h2>
                <a href="{{ route('companies.index') }}" class="text-sm font-bold text-brand-700 hover:text-brand-800">Bekijk ze allemaal <span aria-hidden="true">→</span></a>
            </div>
            <ul class="mt-6 grid grid-cols-3 gap-3 sm:grid-cols-6">
                @foreach ($companies as $company)
                    <li>
                        <a href="{{ route('companies.show', $company) }}" class="flex aspect-square items-center justify-center card p-3 transition hover:ring-brand-300" title="{{ $company->name }}">
                            <x-company-logo :company="$company" class="size-full ring-0" />
                            <span class="sr-only">{{ $company->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-partners />

    {{-- CTA werkgevers --}}
    <section class="container-page mt-16">
        <div class="relative overflow-hidden rounded-card bg-ink-950 px-6 py-10 sm:px-12 sm:py-14">
            <div class="pointer-events-none absolute -right-10 -bottom-20 size-72 rounded-full bg-brand-600/30 blur-3xl" aria-hidden="true"></div>
            <div class="relative max-w-xl">
                <h2 class="text-2xl font-extrabold text-white sm:text-3xl">Werkgever in {{ $site->thePlace() }}?</h2>
                <p class="mt-3 text-base leading-7 text-ink-300">Plaats je vacature en bereik werkzoekenden die om de hoek wonen. Geen tussenpartijen, gewoon rechtstreeks contact. Stages en vrijwilligerswerk zijn altijd gratis.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('employer.register') }}" class="btn-primary">Plaats een vacature</a>
                    <a href="{{ route('packages') }}" class="btn bg-white/10 text-white hover:bg-white/20">Bekijk de pakketten</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
