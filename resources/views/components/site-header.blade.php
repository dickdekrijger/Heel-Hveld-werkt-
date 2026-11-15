@php
    $nav = [
        ['Vacatures', route('vacancies.index'), 'vacatures*'],
        ['Bedrijven', route('companies.index'), 'bedrijven*'],
        ['Meedoen', route('participate'), 'meedoen*'],
        ['Voor werkgevers', route('packages'), 'werkgevers/pakketten'],
        ['Over ons', route('about'), 'over-ons'],
    ];
    $user = auth()->user();
@endphp
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-ink-200 bg-white/95 backdrop-blur">
    <div class="container-page flex h-16 items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="Heel Hardinxveld Werkt, naar de homepage">
            <img src="{{ asset('images/logo.png') }}" alt="Heel Hardinxveld Werkt" class="h-9 w-auto">
        </a>

        <nav class="hidden items-center gap-1 xl:flex" aria-label="Hoofdmenu">
            @foreach ($nav as [$label, $href, $pattern])
                <a href="{{ $href }}" @class([
                    'rounded-control px-2.5 py-2 text-sm font-semibold whitespace-nowrap transition xl:px-3',
                    'text-brand-700 bg-brand-50' => request()->is($pattern),
                    'text-ink-700 hover:bg-ink-100 hover:text-ink-900' => ! request()->is($pattern),
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-2 xl:flex">
            @auth
                <a href="{{ $user->homeRoute() }}" class="btn-ghost whitespace-nowrap">
                    {{ $user->isEmployer() ? 'Mijn portaal' : ($user->isAdmin() ? 'Beheer' : 'Mijn account') }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn-ghost whitespace-nowrap">Uitloggen</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn-ghost">Inloggen</a>
            @endauth
            @if (! $user || $user->isEmployer())
                <a href="{{ $user?->isEmployer() ? route('employer.vacancies.create') : route('employer.login') }}" class="btn-primary whitespace-nowrap">Plaats een vacature</a>
            @endif
        </div>

        <button type="button" class="btn-ghost -mr-2 xl:hidden" @click="open = !open" :aria-expanded="open" aria-controls="mobile-menu">
            <span class="sr-only">Menu</span>
            <svg x-show="!open" class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg x-show="open" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <div id="mobile-menu" x-show="open" x-cloak x-transition.origin.top class="border-t border-ink-200 bg-white xl:hidden">
        <nav class="container-page flex flex-col gap-1 py-3" aria-label="Mobiel menu">
            @foreach ($nav as [$label, $href, $pattern])
                <a href="{{ $href }}" class="rounded-control px-3 py-2.5 text-base font-semibold text-ink-800 hover:bg-ink-100">{{ $label }}</a>
            @endforeach
            <div class="mt-2 flex flex-col gap-2 border-t border-ink-200 pt-3">
                @auth
                    <a href="{{ $user->homeRoute() }}" class="btn-secondary">{{ $user->isEmployer() ? 'Werkgeversportaal' : ($user->isAdmin() ? 'Beheer' : 'Mijn account') }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost w-full">Uitloggen</button></form>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary">Inloggen</a>
                @endauth
                @if (! $user || $user->isEmployer())
                    <a href="{{ $user?->isEmployer() ? route('employer.vacancies.create') : route('packages') }}" class="btn-primary">Plaats een vacature</a>
                @endif
            </div>
        </nav>
    </div>
</header>
