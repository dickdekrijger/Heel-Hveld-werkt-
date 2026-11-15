<x-layouts.app title="Meedoen" :description="'Vrijwilligerswerk, een werkervaringsplek of een participatieplek in '.$site->municipality.'. De gemeente helpt je op weg.'">
    <section class="border-b border-ink-200 bg-white">
        <div class="container-page py-12 sm:py-16">
            <p class="eyebrow inline-flex items-center gap-2">@if ($site->coatOfArmsUrl())<img src="{{ $site->coatOfArmsUrl() }}" alt="" class="size-6">@endif Samen met de gemeente {{ $site->municipality }}</p>
            <h1 class="mt-2 max-w-3xl text-3xl font-extrabold tracking-tight sm:text-5xl">Meedoen in {{ $site->thePlace() }}, op jouw tempo</h1>
            <p class="mt-5 max-w-2xl text-lg leading-8 text-ink-600">Niet iedereen stapt direct in een betaalde baan. Via vrijwilligerswerk, een werkervaringsplek of een participatieplek doe je ervaring op, ontmoet je mensen en bouw je je ritme op.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="#aanvragen" class="btn-primary">Vraag een plek aan</a>
                <a href="{{ route('register') }}" class="btn-secondary">Upload je cv</a>
                <a href="mailto:{{ $site->contactEmail() }}" class="btn-ghost">Contact met de gemeente</a>
            </div>
        </div>
    </section>

    <section class="container-page mt-16">
        <h2 class="text-2xl font-extrabold sm:text-3xl">Drie manieren om mee te doen</h2>
        <p class="mt-2 text-ink-600">Weet je niet welke past? Geen probleem, daar helpt de gemeente je bij.</p>
        <div class="mt-8 grid gap-4 md:grid-cols-3" x-data>
            @foreach ($types as $type)
                <div class="flex flex-col card p-6">
                    <p class="eyebrow">{{ $type->eyebrow() }}</p>
                    <h3 class="mt-2 text-xl font-extrabold">{{ $type->label() }}</h3>
                    <p class="mt-3 text-sm leading-6 text-ink-600">{{ $type->description() }}</p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div><dt class="inline font-bold">Voor wie:</dt> <dd class="inline text-ink-600">{{ $type->audience() }}</dd></div>
                        <div><dt class="inline font-bold">Duur:</dt> <dd class="inline text-ink-600">{{ $type->duration() }}</dd></div>
                    </dl>
                    <a href="#aanvragen" @click="$dispatch('choose-type', '{{ $type->value }}')" class="mt-auto pt-6 text-sm font-bold text-brand-700 hover:text-brand-800">Vraag deze plek aan <span aria-hidden="true">→</span></a>
                </div>
            @endforeach
        </div>
    </section>

    <section class="container-page mt-16">
        <h2 class="text-2xl font-extrabold sm:text-3xl">Zo werkt het</h2>
        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Aanvraag', 'Vul het formulier hieronder in of neem contact op.'],
                ['Kennismaking', 'Je krijgt snel een gesprek om te bespreken wat je zoekt.'],
                ['Match', 'Samen zoek je een passende plek bij een organisatie of werkgever in '.$site->thePlace().'.'],
                ['Begeleiding', 'Je start met een vaste contactpersoon en regelmatige gesprekken.'],
            ] as $i => [$step, $text])
                <li class="card p-6">
                    <span class="inline-flex size-9 items-center justify-center rounded-full bg-brand-600 font-extrabold text-white">{{ $i + 1 }}</span>
                    <h3 class="mt-4 font-extrabold">{{ $step }}</h3>
                    <p class="mt-1 text-sm leading-6 text-ink-600">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="container-page mt-16 grid gap-6 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <div class="card bg-ink-950 p-8 text-ink-300 ring-ink-950">
                <h2 class="text-xl font-extrabold text-white">Liever eerst even praten?</h2>
                <p class="mt-2 text-sm leading-6">De gemeente denkt met je mee. Ook als je nog twijfelt of niet weet waar je moet beginnen.</p>
                <ul class="mt-6 space-y-3 text-sm">
                    <li><a href="mailto:{{ $site->contactEmail() }}" class="font-semibold text-white underline-offset-4 hover:underline">Neem contact op met de gemeente</a></li>
                    <li><a href="tel:{{ $site->phoneHref() }}" class="font-semibold text-white underline-offset-4 hover:underline">Bel {{ $site->name }}: {{ $site->phone }}</a></li>
                    <li>Loop binnen: {{ $site->street }}@if ($site->walk_in_hours) ({{ $site->walk_in_hours }})@endif</li>
                </ul>
            </div>
        </div>

        <div id="aanvragen" class="scroll-mt-24 card p-6 sm:p-8 lg:col-span-3"
             x-data="{ type: @js(old('type', 'vrijwilligerswerk')) }" @choose-type.window="type = $event.detail">
            <h2 class="text-xl font-extrabold">Vraag een plek aan</h2>
            @if (session('participation_sent'))
                <div class="mt-4 rounded-control bg-emerald-50 p-4 text-sm font-semibold text-emerald-900 ring-1 ring-emerald-200" role="status">{{ session('participation_sent') }}</div>
            @else
                <form method="POST" action="{{ route('participate.store') }}" class="relative mt-6 space-y-5">
                    @csrf
                    <x-form.honeypot />
                    <fieldset>
                        <legend class="label">Soort plek</legend>
                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach ($types as $type)
                                <label class="flex cursor-pointer items-center gap-2 rounded-control px-3 py-2.5 text-sm font-semibold ring-1 ring-ink-200 ring-inset has-checked:bg-brand-50 has-checked:text-brand-800 has-checked:ring-brand-600">
                                    <input type="radio" name="type" value="{{ $type->value }}" x-model="type" class="text-brand-600 focus:ring-brand-600">
                                    {{ $type->label() }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <x-form.input name="name" label="Naam" required bag="participation" autocomplete="name" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-form.input name="phone" label="Telefoon" type="tel" bag="participation" autocomplete="tel" />
                        <x-form.input name="email" label="E-mail" type="email" bag="participation" autocomplete="email" />
                    </div>
                    <x-form.input name="hours_per_week" label="Hoeveel uur per week?" bag="participation" placeholder="Bijvoorbeeld 8 uur" />
                    <x-form.textarea name="interests" label="Waar ben je goed in of wat lijkt je leuk?" bag="participation" />
                    <p class="text-xs leading-5 text-ink-500">Mijn aanvraag gaat rechtstreeks naar de gemeente. Mijn gegevens worden niet met werkgevers gedeeld zonder mijn toestemming.</p>
                    <button class="btn-primary">Verstuur aanvraag</button>
                </form>
            @endif
        </div>
    </section>

    <section id="aanbieden" class="container-page mt-16 scroll-mt-24">
        <div class="grid gap-6 card p-6 sm:p-8 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <p class="eyebrow">Organisatie of werkgever?</p>
                <h2 class="mt-2 text-xl font-extrabold">Bied een plek aan</h2>
                <p class="mt-2 text-sm leading-6 text-ink-600">Bied een vrijwilligers-, werkervarings- of participatieplek aan. De gemeente helpt met de begeleiding. Laat een bericht achter, dan zorgen we dat het bij de juiste persoon terechtkomt.</p>
            </div>
            <div class="lg:col-span-3">
                @if (session('contact_sent'))
                    <div class="rounded-control bg-emerald-50 p-4 text-sm font-semibold text-emerald-900 ring-1 ring-emerald-200" role="status">{{ session('contact_sent') }}</div>
                @else
                    <form method="POST" action="{{ route('contact.store') }}" class="relative space-y-5">
                        @csrf
                        <x-form.honeypot />
                        <x-form.select name="type" id="c-type" label="Soort plek" bag="contact" placeholder="Weet ik nog niet"
                            :options="collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])" />
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-form.input name="name" id="c-name" label="Naam" required bag="contact" />
                            <x-form.input name="organisation" id="c-org" label="Organisatie (optioneel)" bag="contact" />
                        </div>
                        <x-form.input name="email" id="c-email" label="E-mailadres" type="email" required bag="contact" />
                        <x-form.textarea name="message" id="c-message" label="Waar kunnen we mee helpen?" required bag="contact" />
                        <button class="btn-dark">Verstuur bericht</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>
