<x-admin-portal title="Beheer">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="card p-5"><dt class="text-sm font-semibold text-ink-500">{{ $label }}</dt><dd class="mt-1 text-3xl font-extrabold">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('admin.participation.index', ['status' => 'new']) }}" class="btn-secondary">{{ $openParticipation }} nieuwe meedoen-aanvragen</a>
        <a href="{{ route('admin.messages.index') }}" class="btn-secondary">{{ $openMessages }} open berichten</a>
        <a href="{{ route('admin.companies.index', ['pakket' => 'geen']) }}" class="btn-secondary">Bedrijven zonder pakket</a>
    </div>
    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <section>
            <h2 class="text-lg font-extrabold">Nieuwste bedrijven</h2>
            <div class="mt-3 divide-y divide-ink-100 card">
                @foreach ($newCompanies as $company)
                    <a href="{{ route('admin.companies.edit', $company->id) }}" class="flex items-center justify-between p-4 hover:bg-ink-50">
                        <span class="font-bold">{{ $company->name }}</span>
                        <span class="text-sm text-ink-500">{{ $company->package?->label() ?? 'geen pakket' }} · {{ $company->created_at->locale('nl')->diffForHumans() }}</span>
                    </a>
                @endforeach
            </div>
        </section>
        <section>
            <h2 class="text-lg font-extrabold">Nieuwste vacatures</h2>
            <div class="mt-3 divide-y divide-ink-100 card">
                @foreach ($recentVacancies as $vacancy)
                    <a href="{{ route('vacancies.show', $vacancy) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-ink-50">
                        <span class="min-w-0"><span class="block truncate font-bold">{{ $vacancy->title }}</span><span class="text-sm text-ink-500">{{ $vacancy->company->name }}</span></span>
                        <span class="badge shrink-0 bg-ink-100 text-ink-700 ring-ink-200">{{ $vacancy->status->label() }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</x-admin-portal>
