<div x-data="{ filtersOpen: false, alertOpen: false }">
    <section class="border-b border-ink-200 bg-white">
        <div class="container-page flex flex-col gap-4 py-8 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
                    {{ $vacancies->total() }} {{ $vacancies->total() === 1 ? 'vacature' : 'vacatures' }} in {{ $site->thePlace() }}
                </h1>
                <p class="mt-1 text-sm text-ink-500" wire:loading.delay>Bezig met zoeken…</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="btn-secondary lg:hidden" @click="filtersOpen = true">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 5h18M6 12h12M10 19h4"/></svg> Filters
                </button>
                <button type="button" wire:click="$toggle('showMap')" class="btn-secondary" aria-pressed="{{ $showMap ? 'true' : 'false' }}">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 20l-6-3V4l6 3 6-3 6 3v13l-6-3-6 3zM9 7v13M15 4v13"/></svg>
                    {{ $showMap ? 'Lijst tonen' : 'Kaart tonen' }}
                </button>
                <label class="sr-only" for="sort">Sorteer op</label>
                <select id="sort" wire:model.live="sort" class="input w-auto py-2 pr-9">
                    <option value="nieuwste">Nieuwste eerst</option>
                    <option value="salaris">Hoogste salaris</option>
                    @if ($origin)<option value="afstand">Dichtstbij</option>@endif
                </select>
            </div>
        </div>
    </section>

    <div class="container-page mt-8 grid gap-8 lg:grid-cols-[280px_1fr]">
        {{-- Filters: zijbalk op desktop, schuiflade op mobiel --}}
        <div x-show="filtersOpen" x-cloak class="fixed inset-0 z-40 bg-ink-950/40 lg:hidden" @click="filtersOpen = false"></div>
        <aside :class="filtersOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-80 max-w-[90vw] -translate-x-full overflow-y-auto bg-ink-50 p-5 transition-transform lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:overflow-visible lg:bg-transparent lg:p-0"
               aria-label="Filters">
            <div class="mb-4 flex items-center justify-between lg:hidden">
                <h2 class="text-lg font-extrabold">Filters</h2>
                <button type="button" class="btn-ghost" @click="filtersOpen = false">Sluiten</button>
            </div>

            <div class="space-y-6">
                <div>
                    <label for="q" class="label">Zoeken</label>
                    <input id="q" type="search" wire:model.live.debounce.350ms="q" placeholder="Functie, bedrijf, trefwoord" class="input">
                </div>

                <div class="card p-4">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-extrabold">Werk op fietsafstand</h3>
                        <span class="badge bg-accent-100 text-accent-700 ring-amber-200">Nieuw</span>
                    </div>
                    <label for="postcode" class="mt-3 block text-xs font-semibold text-ink-600">Vanaf postcode</label>
                    <input id="postcode" type="text" wire:model.live.debounce.600ms="postcode" placeholder="3371 AS" class="input mt-1 uppercase" autocomplete="postal-code" maxlength="7">
                    @if ($postcodeError)<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $postcodeError }}</p>@endif
                    <div class="mt-3 grid grid-cols-2 gap-1 rounded-control bg-ink-100 p-1" role="radiogroup" aria-label="Vervoer">
                        @foreach (['fietsen' => 'Fietsen', 'lopen' => 'Lopen'] as $value => $label)
                            <label class="cursor-pointer rounded-md px-3 py-1.5 text-center text-sm font-semibold text-ink-600 has-checked:bg-white has-checked:text-ink-900 has-checked:shadow-sm">
                                <input type="radio" class="sr-only" wire:model.live="mode" value="{{ $value }}">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <label for="maxMinutes" class="mt-3 block text-xs font-semibold text-ink-600">Maximale reistijd</label>
                    <select id="maxMinutes" wire:model.live="maxMinutes" class="input mt-1">
                        @foreach ([5, 10, 15, 20, 30] as $m)<option value="{{ $m }}">{{ $m }} min</option>@endforeach
                    </select>
                </div>

                @foreach ([
                    ['Soort werk', 'types', collect($typeOptions)->mapWithKeys(fn ($t) => [$t->value => $t->label()])],
                    ['Uren per week', 'hours', collect($hourOptions)],
                    ['Sector', 'sectors', $allSectors->pluck('name', 'slug')],
                ] as [$heading, $model, $options])
                    <fieldset>
                        <legend class="mb-2 text-sm font-extrabold">{{ $heading }}</legend>
                        <div class="space-y-1">
                            @foreach ($options as $value => $label)
                                @php($count = $this->facets[$model][$value] ?? 0)
                                @continue($count === 0 && ! in_array($value, (array) $this->{$model}, true))
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-1.5 text-sm hover:bg-white">
                                    <input type="checkbox" wire:model.live="{{ $model }}" value="{{ $value }}" class="checkbox">
                                    <span class="flex-1">{{ $label }}</span>
                                    <span class="text-xs font-semibold text-ink-500">{{ $count }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach

                @if ($q || $types || $hours || $sectors || $postcode)
                    <button type="button" wire:click="clearFilters" class="text-sm font-bold text-brand-700 hover:text-brand-800">Alle filters wissen</button>
                @endif

                <div class="card bg-brand-50 p-4 ring-brand-100">
                    <h3 class="text-sm font-extrabold text-brand-900">Vacature-alert</h3>
                    <p class="mt-1 text-sm text-brand-900/80">Nieuwe vacatures direct in je mailbox.</p>
                    <button type="button" class="btn-primary mt-3 w-full" @click="alertOpen = true; filtersOpen = false">Maak een alert</button>
                </div>
            </div>
        </aside>

        {{-- Resultaten --}}
        <div class="min-w-0">
            @if ($showMap)
                <div wire:ignore x-data="vacancyMap(@js($markers))" x-on:map-markers.window="render($event.detail.markers)" class="mb-6 overflow-hidden card">
                    <div x-ref="canvas" class="h-[420px] w-full" role="region" aria-label="Kaart met vacatures"></div>
                </div>
            @endif

            <div class="space-y-3" wire:loading.class="opacity-60">
                @forelse ($vacancies as $vacancy)
                    <x-vacancy-row :vacancy="$vacancy" wire:key="v-{{ $vacancy->id }}" />
                @empty
                    <div class="card p-10 text-center">
                        <h2 class="text-lg font-extrabold">Geen vacatures gevonden</h2>
                        <p class="mt-2 text-sm text-ink-600">Probeer minder filters, of zet een vacature-alert aan, dan hoor je het als er iets nieuws bijkomt.</p>
                        <div class="mt-5 flex justify-center gap-3">
                            <button type="button" wire:click="clearFilters" class="btn-secondary">Filters wissen</button>
                            <button type="button" class="btn-primary" @click="alertOpen = true">Maak een alert</button>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-8">{{ $vacancies->links() }}</div>
        </div>
    </div>

    {{-- Alert-dialoog --}}
    <div x-show="alertOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-ink-950/50 p-4 sm:items-center" @keydown.escape.window="alertOpen = false" role="dialog" aria-modal="true" aria-labelledby="alert-title">
        <div class="w-full max-w-lg card p-6 shadow-xl" @click.outside="alertOpen = false" x-trap.noscroll="alertOpen">
            <div class="flex items-start justify-between gap-4">
                <h2 id="alert-title" class="text-xl font-extrabold">Vacature-alert</h2>
                <button type="button" class="btn-ghost -mt-2 -mr-2" @click="alertOpen = false" aria-label="Sluiten">×</button>
            </div>
            <livewire:vacancy-alert-form :sector="$sectors[0] ?? null" />
        </div>
    </div>
</div>
