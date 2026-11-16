@php
    $url = route('vacancies.show', $vacancy);
    $shareText = "{$vacancy->title} bij {$vacancy->company->name}: {$url}";
@endphp
<x-layouts.app :title="$vacancy->title.' bij '.$vacancy->company->name" :description="$vacancy->excerpt()">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $vacancy->title,
            'description' => (string) $vacancy->descriptionHtml(),
            'datePosted' => $vacancy->published_at?->toDateString(),
            'validThrough' => $vacancy->closes_at?->endOfDay()->toIso8601String(),
            'employmentType' => match ($vacancy->employment_type->value) { 'fulltime' => 'FULL_TIME', 'parttime', 'bijbaan' => 'PART_TIME', 'tijdelijk' => 'TEMPORARY', 'freelance' => 'CONTRACTOR', 'stage' => 'INTERN', default => 'VOLUNTEER' },
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $vacancy->company->name, 'sameAs' => $vacancy->company->website]),
            'jobLocation' => ['@type' => 'Place', 'address' => array_filter(['@type' => 'PostalAddress', 'addressLocality' => $vacancy->location, 'postalCode' => $vacancy->postcode ?? $vacancy->company->postcode, 'addressCountry' => 'NL'])],
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    @if ($isPreview)
        <div class="bg-amber-50 py-2 text-center text-sm font-semibold text-amber-900">Voorbeeldweergave: deze vacature is nog niet openbaar zichtbaar ({{ $vacancy->status->label() }}).</div>
    @endif

    <section class="border-b border-ink-200 bg-white">
        <div class="container-page py-8 sm:py-12">
            <a href="{{ route('vacancies.index') }}" class="text-sm font-semibold text-ink-600 hover:text-ink-900"><span aria-hidden="true">←</span> Terug naar alle vacatures</a>
            <div class="mt-5 flex flex-wrap items-center gap-2">
                <span class="badge {{ $vacancy->employment_type->badgeClasses() }}">{{ $vacancy->employment_type->label() }}</span>
                @if ($vacancy->hoursLabel())<span class="badge bg-ink-100 text-ink-700 ring-ink-200">{{ $vacancy->hoursLabel() }}</span>@endif
                @if ($vacancy->salaryLabel())<span class="badge bg-ink-100 text-ink-700 ring-ink-200">{{ $vacancy->salaryLabel() }}</span>@endif
                @if ($vacancy->sector)<span class="badge bg-ink-100 text-ink-700 ring-ink-200">{{ $vacancy->sector->name }}</span>@endif
            </div>
            <h1 class="mt-3 max-w-3xl text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $vacancy->title }}</h1>
            <p class="mt-3 text-ink-600">
                <a href="{{ route('companies.show', $vacancy->company) }}" class="font-bold text-ink-900 hover:text-brand-700">{{ $vacancy->company->name }}</a>
                <span class="text-ink-300">·</span> {{ $vacancy->location }}
                @if ($vacancy->published_at)<span class="text-ink-300">·</span> geplaatst {{ $vacancy->published_at->locale('nl')->diffForHumans() }}@endif
            </p>
        </div>
    </section>

    <div class="container-page mt-8 grid gap-8 lg:grid-cols-[1fr_340px]">
        <article class="min-w-0 space-y-6">
            <div x-data="{ copied: false, copy(t) { navigator.clipboard.writeText(t); this.copied = true; setTimeout(() => this.copied = false, 2000) } }" class="card p-5">
                <p class="font-extrabold">Ken je iemand voor deze baan?</p>
                <p class="text-sm text-ink-600">Deel of tip de vacature met één tik.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="https://wa.me/?text={{ urlencode($shareText) }}" target="_blank" rel="noopener" class="btn-secondary py-2"><span class="inline-flex size-5 items-center justify-center rounded bg-[#25d366] text-[10px] font-black text-white">W</span> WhatsApp</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}" target="_blank" rel="noopener" class="btn-secondary py-2"><span class="inline-flex size-5 items-center justify-center rounded bg-[#1877f2] text-[10px] font-black text-white">F</span> Facebook</a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($url) }}" target="_blank" rel="noopener" class="btn-secondary py-2"><span class="inline-flex size-5 items-center justify-center rounded bg-[#0a66c2] text-[10px] font-black text-white">L</span> LinkedIn</a>
                    <a href="mailto:?subject={{ rawurlencode($vacancy->title) }}&body={{ rawurlencode($shareText) }}" class="btn-secondary py-2"><span class="inline-flex size-5 items-center justify-center rounded bg-ink-700 text-[10px] font-black text-white">E</span> E-mail</a>
                    <button type="button" @click="copy(@js($url))" class="btn-secondary py-2"><span x-text="copied ? 'Gekopieerd!' : 'Link kopiëren'">Link kopiëren</span></button>
                </div>
            </div>

            <div class="card p-6 sm:p-8">
                <div class="prose-vacancy">{{ $vacancy->descriptionHtml() }}</div>
            </div>
        </article>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-6">
                <h2 class="text-lg font-extrabold">Interesse?</h2>
                @if ($hasApplied)
                    <p class="mt-3 rounded-control bg-emerald-50 p-3 text-sm font-semibold text-emerald-900 ring-1 ring-emerald-200">Je hebt op deze vacature gesolliciteerd. Bekijk de status in <a href="{{ route('account.dashboard') }}" class="underline">je account</a>.</p>
                @else
                    <a href="{{ route('applications.create', $vacancy) }}" @if ($vacancy->apply_url) target="_blank" rel="noopener" @endif class="btn-primary mt-4 w-full py-3">Solliciteer direct</a>
                @endif
                <div class="mt-2 grid gap-2">
                    @auth
                        @if (auth()->user()->isCandidate())
                            <form method="POST" action="{{ route('vacancies.save', $vacancy) }}">
                                @csrf
                                <button class="btn-secondary w-full">{{ $isSaved ? '★ Bewaard' : '☆ Bewaren' }}</button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary w-full">☆ Bewaren</a>
                    @endauth
                    @if ($phone = $vacancy->contactPhone())
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="btn-secondary w-full">Bel {{ $phone }}</a>
                    @endif
                </div>
                <ul class="mt-4 space-y-1.5 text-xs text-ink-500">
                    @if ($vacancy->closes_at)<li>Reageren kan tot {{ $vacancy->closes_at->locale('nl')->translatedFormat('j F') }}</li>@endif
                    <li>Je solliciteert rechtstreeks bij het bedrijf</li>
                </ul>
            </div>

            <div class="card p-6">
                <div class="flex items-center gap-3">
                    <x-company-logo :company="$vacancy->company" class="size-12" />
                    <div>
                        <p class="font-extrabold">{{ $vacancy->company->name }}</p>
                        <p class="text-sm text-ink-500">{{ $vacancy->company->city }}</p>
                    </div>
                </div>
                @if ($vacancy->company->about)<p class="mt-4 text-sm leading-6 text-ink-600">{{ $vacancy->company->excerpt() }}</p>@endif
                <a href="{{ route('companies.show', $vacancy->company) }}" class="mt-4 inline-block text-sm font-bold text-brand-700 hover:text-brand-800">Alle vacatures van dit bedrijf <span aria-hidden="true">→</span></a>
            </div>

            <div class="card p-6">
                <h2 class="text-sm font-extrabold">Locatie</h2>
                <p class="mt-1 text-sm text-ink-600">{{ $vacancy->company->address ? $vacancy->company->address.', ' : '' }}{{ $vacancy->location }}</p>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(($vacancy->company->address ? $vacancy->company->address.', ' : '').$vacancy->location) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-bold text-brand-700">Bekijk op de kaart <span aria-hidden="true">→</span></a>
            </div>
        </aside>
    </div>

    @if ($more->isNotEmpty())
        <section class="container-page mt-16">
            <h2 class="text-2xl font-extrabold">Meer bij {{ $vacancy->company->name }}</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($more as $other)<x-vacancy-card :vacancy="$other" compact />@endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
