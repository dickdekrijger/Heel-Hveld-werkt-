<x-employer-portal title="Werkgeversportaal" :heading="$company->name">
    <x-slot:actions>
        @if ($company->isListed())<a href="{{ route('companies.show', $company) }}" class="btn-secondary" target="_blank">Bekijk bedrijfspagina</a>@endif
        <a href="{{ route('employer.vacancies.create') }}" class="btn-primary">+ Nieuwe vacature</a>
    </x-slot:actions>

    @unless ($company->package)
        <div class="mb-6 flex flex-col gap-3 rounded-card bg-amber-50 p-5 ring-1 ring-amber-200 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-amber-900"><strong>Je bedrijfspagina staat nog niet online.</strong> Je kunt vacatures alvast klaarzetten. Kies een pakket om ze te publiceren; stages en vrijwilligerswerk zijn altijd gratis.</p>
            <a href="{{ route('employer.package') }}" class="btn-primary shrink-0">Kies een pakket</a>
        </div>
    @endunless

    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ([
            ['Online', $stats['live'], route('employer.vacancies.index')],
            ['Concepten', $stats['drafts'], route('employer.vacancies.index')],
            ['Nieuwe sollicitaties', $stats['new'], route('employer.applications.index', ['status' => 'new'])],
            ['Weergaven', $stats['views'], null],
            ['Volgers', $stats['followers'], null],
        ] as [$label, $value, $href])
            <div class="card p-5">
                <dt class="text-sm font-semibold text-ink-500">{{ $label }}</dt>
                <dd class="mt-1 text-3xl font-extrabold">@if ($href)<a href="{{ $href }}" class="hover:text-brand-700">{{ $value }}</a>@else{{ $value }}@endif</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_320px]">
        <div class="space-y-8">
            <section>
                <div class="flex items-center justify-between"><h2 class="text-lg font-extrabold">Recente sollicitaties</h2><a href="{{ route('employer.applications.index') }}" class="text-sm font-bold text-brand-700">Alle <span aria-hidden="true">→</span></a></div>
                <div class="mt-3 divide-y divide-ink-100 card">
                    @forelse ($recentApplications as $application)
                        <a href="{{ route('employer.applications.show', $application) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-ink-50">
                            <div class="min-w-0"><p class="truncate font-bold">{{ $application->name }}</p><p class="truncate text-sm text-ink-500">{{ $application->vacancy->title }} · {{ $application->created_at->locale('nl')->diffForHumans() }}</p></div>
                            <span class="badge shrink-0 {{ $application->status->badgeClasses() }}">{{ $application->status->label() }}</span>
                        </a>
                    @empty
                        <p class="p-5 text-sm text-ink-600">Nog geen sollicitaties binnen.</p>
                    @endforelse
                </div>
            </section>
            <section>
                <div class="flex items-center justify-between"><h2 class="text-lg font-extrabold">Je vacatures</h2><a href="{{ route('employer.vacancies.index') }}" class="text-sm font-bold text-brand-700">Beheren <span aria-hidden="true">→</span></a></div>
                <div class="mt-3 divide-y divide-ink-100 card">
                    @forelse ($vacancies as $vacancy)
                        <a href="{{ route('employer.vacancies.edit', $vacancy) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-ink-50">
                            <div class="min-w-0"><p class="truncate font-bold">{{ $vacancy->title }}</p><p class="text-sm text-ink-500">{{ $vacancy->applications_count }} sollicitaties · {{ $vacancy->views }} weergaven</p></div>
                            <span class="badge shrink-0 bg-ink-100 text-ink-700 ring-ink-200">{{ $vacancy->status->label() }}</span>
                        </a>
                    @empty
                        <p class="p-5 text-sm text-ink-600">Nog geen vacatures. <a href="{{ route('employer.vacancies.create') }}" class="font-bold text-brand-700">Zet je eerste vacature klaar</a></p>
                    @endforelse
                </div>
            </section>
        </div>
        <aside class="space-y-4">
            <div class="card p-6">
                <h2 class="font-extrabold">Je pakket</h2>
                @if ($company->package)
                    <p class="mt-1 text-2xl font-extrabold text-brand-700">{{ $company->package->label() }}</p>
                    <p class="text-sm text-ink-600">{{ $company->paidLiveCount() }} van {{ $company->package->limit() ?? '∞' }} betaalde vacatures online</p>
                @else
                    <p class="mt-1 text-sm text-ink-600">Nog geen pakket gekozen.</p>
                @endif
                <a href="{{ route('employer.package') }}" class="mt-3 inline-block text-sm font-bold text-brand-700">Pakket wijzigen <span aria-hidden="true">→</span></a>
            </div>
            <div class="card p-6">
                <h2 class="font-extrabold">Zo kom je goed in beeld</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($checklist as $item => $done)
                        <li class="flex items-center gap-2 {{ $done ? 'text-ink-500 line-through' : 'text-ink-800' }}">
                            <span class="inline-flex size-5 items-center justify-center rounded-full text-xs font-bold {{ $done ? 'bg-emerald-100 text-emerald-700' : 'bg-ink-100 text-ink-500' }}">{{ $done ? '✓' : '' }}</span>{{ $item }}
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('employer.company') }}" class="mt-4 inline-block text-sm font-bold text-brand-700">Bedrijfspagina bewerken <span aria-hidden="true">→</span></a>
            </div>
        </aside>
    </div>
</x-employer-portal>
