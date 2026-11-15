<x-layouts.app :title="'Bedrijven in '.$site->thePlace()">
    <x-page-header :title="$companies->total().' bedrijven in '.$site->thePlace()" intro="Bekijk wie er meedoet en volg bedrijven voor nieuwe vacatures.">
        <form method="GET" class="mt-6 flex max-w-md gap-2" role="search">
            <label for="cq" class="sr-only">Zoek een bedrijf</label>
            <input id="cq" name="q" type="search" value="{{ request('q') }}" placeholder="Zoek een bedrijf" class="input">
            <button class="btn-dark">Zoek</button>
        </form>
    </x-page-header>

    <section class="container-page mt-10">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($companies as $company)
                <a href="{{ route('companies.show', $company) }}" class="flex items-center gap-4 card p-5 transition hover:ring-brand-300 hover:shadow-md">
                    <x-company-logo :company="$company" class="size-14 shrink-0" />
                    <div class="min-w-0">
                        <h2 class="truncate font-extrabold">{{ $company->name }}</h2>
                        <p class="text-sm font-semibold {{ $company->live_count ? 'text-brand-700' : 'text-ink-500' }}">{{ $company->live_count }} {{ $company->live_count === 1 ? 'vacature' : 'vacatures' }}</p>
                        @if ($company->sector)<p class="text-xs text-ink-500">{{ $company->sector->name }}</p>@endif
                    </div>
                </a>
            @empty
                <p class="text-ink-600">Geen bedrijven gevonden.</p>
            @endforelse
        </div>
        <div class="mt-8">{{ $companies->links() }}</div>
    </section>
</x-layouts.app>
