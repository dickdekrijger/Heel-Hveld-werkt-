@php($c = config('hhw.contact'))
<x-layouts.app title="Vacaturepakketten voor werkgevers" description="Plaats je vacatures op Heel Hardinxveld Werkt. Stages en vrijwilligerswerk zijn gratis.">
    <x-page-header eyebrow="Voor werkgevers" title="Vacaturepakketten"
        intro="Kies het pakket dat past bij het aantal vacatures dat je per jaar plaatst. Vrijwilligersfuncties en stages zijn bij elk pakket gratis." />

    <section class="container-page mt-10">
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            @foreach (\App\Enums\Package::cases() as $package)
                <div @class(['relative flex flex-col card p-6', 'ring-2 ring-brand-600' => $package->isPopular()])>
                    @if ($package->isPopular())
                        <span class="absolute -top-3 left-6 rounded-full bg-brand-600 px-3 py-1 text-xs font-bold text-white">Meest gekozen</span>
                    @endif
                    <h2 class="text-lg font-extrabold">{{ $package->label() }}</h2>
                    <p class="text-sm text-ink-600">{{ $package->range() }}</p>
                    <p class="mt-5">
                        @if ($package->monthlyPrice())
                            <span class="text-4xl font-extrabold">€ {{ $package->monthlyPrice() }}</span>
                            <span class="text-sm text-ink-500">per maand</span>
                        @else
                            <span class="text-3xl font-extrabold">Op aanvraag</span>
                        @endif
                    </p>
                    <p class="text-xs text-ink-500">ex btw, facturatie jaarlijks vooraf</p>
                    <ul class="mt-6 space-y-2.5 text-sm text-ink-700">
                        @foreach (array_filter([
                            'Eigen bedrijfspagina met tekst, foto\'s en logo',
                            'Vrijwilligersfuncties en stages gratis',
                            'Geen concurrentie van recruitmentbureaus',
                            $package->hasCvDatabase() ? 'Toegang tot de cv-database van het dorp' : null,
                        ]) as $feature)
                            <li class="flex gap-2"><svg class="mt-0.5 size-4 shrink-0 text-brand-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-auto pt-6">
                        @if ($package === \App\Enums\Package::Custom)
                            <a href="mailto:{{ $c['email'] }}?subject=Vacaturepakket%20op%20maat" class="btn-secondary w-full">Neem contact op</a>
                        @else
                            <a href="{{ auth()->user()?->isEmployer() ? route('employer.package') : route('employer.register', ['pakket' => $package->value]) }}"
                               class="{{ $package->isPopular() ? 'btn-primary' : 'btn-secondary' }} w-full">Kies {{ $package->label() }}</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 flex flex-col gap-4 card p-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-extrabold"><span class="text-brand-600">+</span> Extra: social media campagnes per vacature</h2>
                <p class="mt-1 text-sm text-ink-600">Geef een vacature een boost op social media: € {{ implode(', € ', array_slice(config('hhw.boost_rates'), 0, -1)) }} of € {{ last(config('hhw.boost_rates')) }} per dag per vacature. Toepasbaar op alle pakketten.</p>
            </div>
            <a href="mailto:{{ $c['email'] }}?subject=Social%20media%20campagne" class="btn-secondary shrink-0">Meer weten</a>
        </div>

        <p class="mt-6 text-sm text-ink-500">Alle prijzen per maand, exclusief btw. Looptijd 1 jaar, automatisch verlengd. Je betaalt op factuur achteraf: je hoeft nu niets af te rekenen.</p>
    </section>
</x-layouts.app>
