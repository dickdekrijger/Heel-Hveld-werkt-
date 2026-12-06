<x-layouts.app :title="$company->name" :description="$company->excerpt(155)" :noindex="$claimable">
    @if ($claimable)
        {{-- Klaargezette pagina: eerlijk melden dat het bedrijf (nog) niet meedoet. --}}
        <section class="border-b border-amber-200 bg-amber-50">
            <div class="container-page flex flex-col gap-4 py-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-sm text-amber-950">
                    <p class="font-extrabold">{{ $company->name }} doet nog niet mee op {{ $site->name }}.</p>
                    <p class="mt-1">We hebben deze pagina zelf klaargezet. Neemt niemand hem over, dan verdwijnt hij over {{ $company->claimDaysLeft() }} {{ $company->claimDaysLeft() === 1 ? 'dag' : 'dagen' }}. Is dit jouw bedrijf? Overnemen is gratis, en je kunt de pagina ook laten weghalen.</p>
                </div>
                <form method="POST" action="{{ route('companies.claim-link', $company) }}" class="shrink-0">
                    @csrf
                    <button class="btn-primary">Dit is mijn bedrijf</button>
                </form>
            </div>
        </section>
    @endif
    <section class="border-b border-ink-200 bg-white">
        <div class="container-page py-8 sm:py-12">
            <a href="{{ route('companies.index') }}" class="text-sm font-semibold text-ink-600 hover:text-ink-900"><span aria-hidden="true">←</span> Alle bedrijven</a>
            <div class="mt-6 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-5">
                    <x-company-logo :company="$company" class="size-20 shrink-0 text-xl" />
                    <div>
                        <h1 class="text-3xl font-extrabold tracking-tight">{{ $company->name }}</h1>
                        <p class="mt-1 text-ink-600">
                            {{ $company->city }}
                            @if ($company->sector)<span class="text-ink-300">·</span> {{ $company->sector->name }}@endif
                            @if ($company->website)<span class="text-ink-300">·</span> <a href="{{ $company->website }}" target="_blank" rel="noopener nofollow" class="font-semibold text-brand-700 hover:underline">Website</a>@endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @if (! $claimable)
                    @auth
                        @if (auth()->user()->isCandidate())
                            <form method="POST" action="{{ route('companies.follow', $company) }}">
                                @csrf
                                <button class="{{ $isFollowing ? 'btn-secondary' : 'btn-primary' }}">{{ $isFollowing ? '✓ Je volgt dit bedrijf' : '+ Volgen' }}</button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn-primary">+ Volgen</a>
                    @endauth
                    @if ($followers > 0)<span class="text-sm text-ink-500">{{ $followers }} {{ $followers === 1 ? 'volger' : 'volgers' }}</span>@endif
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="container-page mt-8 grid gap-8 lg:grid-cols-[1fr_320px]">
        <div>
            @if ($company->about)
                <div class="card p-6 sm:p-8">
                    <h2 class="text-lg font-extrabold">Over {{ $company->name }}</h2>
                    <div class="prose-vacancy mt-3">{!! nl2br(e($company->about)) !!}</div>
                </div>
            @endif

            <h2 class="mt-10 text-2xl font-extrabold">Openstaande vacatures</h2>
            <div class="mt-4 space-y-3">
                @forelse ($vacancies as $vacancy)
                    <x-vacancy-row :vacancy="$vacancy" />
                @empty
                    <div class="card p-6 text-sm text-ink-600">Er staan nu geen vacatures open bij {{ $company->name }}.@unless ($claimable) Volg het bedrijf om het als eerste te zien als er iets bijkomt.@endunless</div>
                @endforelse
            </div>
        </div>
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            @if (! $claimable || $company->website)
            <div class="card p-6 text-sm">
                <h2 class="font-extrabold">Contact</h2>
                <ul class="mt-3 space-y-2 text-ink-700">
                    @if ($company->address && ! $claimable)<li>{{ $company->address }}<br>{{ $company->postcode }} {{ $company->city }}</li>@endif
                    @if ($company->phone && ! $claimable)<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $company->phone) }}" class="font-semibold hover:text-brand-700">{{ $company->phone }}</a></li>@endif
                    @if ($company->website)<li><a href="{{ $company->website }}" target="_blank" rel="noopener nofollow" class="font-semibold hover:text-brand-700">{{ parse_url($company->website, PHP_URL_HOST) ?: $company->website }}</a></li>@endif
                </ul>
                @if ($company->address && ! $claimable)
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($company->address.', '.$company->city) }}" target="_blank" rel="noopener" class="mt-4 inline-block font-bold text-brand-700">Bekijk op de kaart <span aria-hidden="true">→</span></a>
                @endif
            </div>
            @endif
        </aside>
    </div>
</x-layouts.app>
