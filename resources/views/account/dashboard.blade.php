<x-account-portal title="Mijn account" :heading="'Hoi '.$user->firstName().'!'">
    @if (! $user->cv_path)
        <div class="mb-6 flex flex-col gap-3 rounded-card bg-brand-50 p-5 ring-1 ring-brand-100 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-brand-900"><strong>Tip:</strong> upload je cv, dan solliciteer je met één klik en kunnen werkgevers uit {{ $site->thePlace() }} jou vinden.</p>
            <a href="{{ route('account.profile') }}" class="btn-primary shrink-0">Cv uploaden</a>
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-2">
        <section>
            <h2 class="text-lg font-extrabold">Mijn sollicitaties</h2>
            <div class="mt-3 space-y-2">
                @forelse ($applications as $application)
                    <div class="flex items-center justify-between gap-3 card p-4">
                        <div class="min-w-0">
                            <a href="{{ route('vacancies.show', $application->vacancy) }}" class="block truncate font-bold hover:text-brand-700">{{ $application->vacancy->title }}</a>
                            <p class="text-sm text-ink-500">{{ $application->vacancy->company->name }} · {{ $application->created_at->locale('nl')->translatedFormat('j M Y') }}</p>
                        </div>
                        <span class="badge shrink-0 {{ $application->status->badgeClasses() }}">{{ $application->status->label() }}</span>
                    </div>
                @empty
                    <p class="card p-5 text-sm text-ink-600">Je hebt nog niet gesolliciteerd. <a href="{{ route('vacancies.index') }}" class="font-bold text-brand-700">Bekijk de vacatures</a></p>
                @endforelse
            </div>
        </section>

        <section>
            <h2 class="text-lg font-extrabold">Bewaarde vacatures</h2>
            <div class="mt-3 space-y-2">
                @forelse ($saved as $vacancy)
                    <div class="flex items-center justify-between gap-3 card p-4">
                        <div class="min-w-0">
                            <a href="{{ route('vacancies.show', $vacancy) }}" class="block truncate font-bold hover:text-brand-700">{{ $vacancy->title }}</a>
                            <p class="text-sm text-ink-500">{{ $vacancy->company->name }} @unless ($vacancy->isLive()) · <span class="text-brand-700">niet meer beschikbaar</span>@endunless</p>
                        </div>
                        <form method="POST" action="{{ route('vacancies.save', $vacancy) }}">@csrf<button class="btn-ghost text-xs">Verwijderen</button></form>
                    </div>
                @empty
                    <p class="card p-5 text-sm text-ink-600">Nog niets bewaard. Klik op ‘Bewaren’ bij een vacature om hem hier terug te vinden.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="mt-10">
        <h2 class="text-lg font-extrabold">Bedrijven die je volgt</h2>
        @if ($followed->isEmpty())
            <p class="mt-3 card p-5 text-sm text-ink-600">Je volgt nog geen bedrijven. <a href="{{ route('companies.index') }}" class="font-bold text-brand-700">Bekijk de bedrijven in {{ $site->thePlace() }}</a></p>
        @else
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($followed as $company)
                    <a href="{{ route('companies.show', $company) }}" class="inline-flex items-center gap-2 card px-3 py-2 text-sm font-semibold hover:ring-brand-300">
                        <x-company-logo :company="$company" class="size-7 text-[10px]" /> {{ $company->name }}
                        <span class="text-xs text-ink-500">{{ $company->live_count }}</span>
                    </a>
                @endforeach
            </div>
            @if ($fromFollowed->isNotEmpty())
                <h3 class="mt-6 text-sm font-extrabold text-ink-600">Nieuw bij bedrijven die je volgt</h3>
                <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($fromFollowed as $vacancy)<x-vacancy-card :vacancy="$vacancy" compact />@endforeach
                </div>
            @endif
        @endif
    </section>
</x-account-portal>
