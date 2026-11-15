<x-filament-panels::page>
    <style>
        .hhw-toolbar { display: flex; flex-wrap: wrap; gap: .75rem; }
        .hhw-toolbar .fi-input-wrp { min-width: 14rem; }
        .hhw-board { display: flex; gap: 1rem; overflow-x: auto; padding-bottom: 1rem; align-items: flex-start; }
        .hhw-col { flex: 0 0 17rem; border-radius: .75rem; background: var(--gray-100); padding: .6rem; min-height: 12rem; transition: background .15s; }
        .dark .hhw-col { background: rgb(255 255 255 / .04); }
        .hhw-col.is-over { background: color-mix(in oklab, var(--primary-500) 14%, transparent); }
        .hhw-col-head { display: flex; align-items: center; gap: .5rem; padding: .25rem .25rem .6rem; font-weight: 600; font-size: .875rem; }
        .hhw-dot { width: .6rem; height: .6rem; border-radius: 999px; flex: none; }
        .hhw-count { margin-left: auto; font-size: .75rem; color: var(--gray-500); font-variant-numeric: tabular-nums; }
        .hhw-card { background: white; border-radius: .6rem; padding: .7rem .75rem; margin-bottom: .5rem; box-shadow: 0 0 0 1px rgb(0 0 0 / .06), 0 1px 2px rgb(0 0 0 / .04); cursor: grab; }
        .dark .hhw-card { background: var(--gray-900); box-shadow: 0 0 0 1px rgb(255 255 255 / .08); }
        .hhw-card:active { cursor: grabbing; }
        .hhw-card.is-dragging { opacity: .4; }
        .hhw-card-top { display: flex; gap: .5rem; align-items: flex-start; }
        .hhw-card-name { font-weight: 600; font-size: .875rem; line-height: 1.3; flex: 1; color: inherit; }
        .hhw-card-name:hover { text-decoration: underline; }
        .hhw-icons { display: flex; gap: .2rem; flex: none; }
        .hhw-icons a, .hhw-icons button { color: var(--gray-400); padding: .1rem; border-radius: .3rem; }
        .hhw-icons a:hover, .hhw-icons button:hover { color: var(--primary-600); background: var(--gray-100); }
        .hhw-icons button:disabled { opacity: .3; pointer-events: none; }
        .hhw-meta { font-size: .75rem; color: var(--gray-500); margin-top: .3rem; line-height: 1.4; word-break: break-word; }
        .hhw-chips { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .5rem; }
        .hhw-chip { font-size: .7rem; padding: .05rem .4rem; border-radius: .35rem; box-shadow: inset 0 0 0 1px var(--gray-200); color: var(--gray-700); }
        .dark .hhw-chip { box-shadow: inset 0 0 0 1px var(--gray-700); color: var(--gray-300); }
        .hhw-chip-mail { color: var(--primary-700); background: color-mix(in oklab, var(--primary-500) 10%, transparent); box-shadow: none; }
        .hhw-chip-warn { color: var(--danger-700); background: color-mix(in oklab, var(--danger-500) 10%, transparent); box-shadow: none; }
        .hhw-empty { text-align: center; font-size: .8rem; color: var(--gray-400); padding: 1.5rem .5rem; border: 1px dashed var(--gray-300); border-radius: .6rem; }
        .hhw-more { text-align: center; font-size: .75rem; color: var(--gray-500); padding: .4rem; }
    </style>

    <div class="hhw-toolbar">
        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
            <x-filament::input type="search" wire:model.live.debounce.400ms="search" placeholder="Zoek op naam, plaats of e-mailadres" />
        </x-filament::input.wrapper>
        <x-filament::input.wrapper prefix-icon="heroicon-o-globe-alt">
            <x-filament::input.select wire:model.live="siteId">
                @foreach ($this->getSites() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <x-filament::input.wrapper prefix-icon="heroicon-o-briefcase">
            <x-filament::input.select wire:model.live="vacancyFilter">
                <option value="all">Met en zonder vacatures</option>
                <option value="with">Heeft vacatures</option>
                <option value="without">Heeft geen vacatures</option>
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    <div class="hhw-board" x-data="{ dragging: null, over: null }" wire:loading.class="opacity-60">
        @foreach ($this->getColumns() as $column)
            @php($status = $column['status'])
            <section class="hhw-col" :class="{ 'is-over': over === '{{ $status->value }}' }"
                     x-on:dragover.prevent="over = '{{ $status->value }}'"
                     x-on:dragleave="if (! $el.contains($event.relatedTarget)) over = null"
                     x-on:drop.prevent="over = null; if (dragging) $wire.move(dragging, '{{ $status->value }}'); dragging = null"
                     aria-label="{{ $status->label() }}">
                <header class="hhw-col-head">
                    <span class="hhw-dot" style="background: {{ $status->dot() }}"></span>
                    {{ $status->label() }}
                    <span class="hhw-count">{{ number_format($column['total'], 0, ',', '.') }}</span>
                </header>

                @forelse ($column['companies'] as $company)
                    <article class="hhw-card" draggable="true" wire:key="c-{{ $company->id }}"
                             x-on:dragstart="dragging = {{ $company->id }}; $el.classList.add('is-dragging')"
                             x-on:dragend="$el.classList.remove('is-dragging')">
                        <div class="hhw-card-top">
                            <a class="hhw-card-name" href="{{ $this->editUrl($company) }}">{{ $company->name }}</a>
                            <div class="hhw-icons">
                                <a href="{{ $company->site?->url('/bedrijven/'.$company->slug) }}" target="_blank" title="Voorbeeld"><x-filament::icon icon="heroicon-o-eye" class="h-4 w-4" /></a>
                                <button type="button" title="Uitnodiging mailen" @disabled(! $company->canBeMailed())
                                        wire:click="mountAction('invite', { company: {{ $company->id }} })"><x-filament::icon icon="heroicon-o-envelope" class="h-4 w-4" /></button>
                                @if ($company->website)<a href="{{ $company->website }}" target="_blank" rel="noopener" title="Website"><x-filament::icon icon="heroicon-o-globe-alt" class="h-4 w-4" /></a>@endif
                            </div>
                        </div>
                        <p class="hhw-meta">{{ collect([$company->city, $company->phone, $company->email])->filter()->implode(' · ') }}</p>
                        <div class="hhw-chips">
                            <span class="hhw-chip">{{ $company->live_count }} {{ $company->live_count === 1 ? 'vacature' : 'vacatures' }}</span>
                            @if ($company->package)<span class="hhw-chip">{{ $company->package->label() }}</span>@endif
                            @if ($company->mail_refused_at)
                                <span class="hhw-chip hhw-chip-warn">geen mail</span>
                            @elseif ($company->last_mailed_at ?? $company->invited_at)
                                <span class="hhw-chip hhw-chip-mail">✉ {{ ($company->last_mailed_at ?? $company->invited_at)->format('d-m') }}</span>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="hhw-empty">Sleep een bedrijf hierheen</div>
                @endforelse

                @if ($column['total'] > count($column['companies']))
                    <p class="hhw-more">en {{ number_format($column['total'] - count($column['companies']), 0, ',', '.') }} meer · zoek of filter om ze te vinden</p>
                @endif
            </section>
        @endforeach
    </div>

</x-filament-panels::page>
