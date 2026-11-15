<x-employer-portal title="Vacatures">
    <x-slot:actions><a href="{{ route('employer.vacancies.create') }}" class="btn-primary">+ Nieuwe vacature</a></x-slot:actions>

    @if ($company->package)
        <p class="mb-4 text-sm text-ink-600">Pakket <strong>{{ $company->package->label() }}</strong>: {{ $company->paidLiveCount() }} van {{ $company->package->limit() ?? '∞' }} betaalde vacatures online. Stages en vrijwilligerswerk tellen niet mee.</p>
    @endif

    <div class="overflow-x-auto card">
        <table class="min-w-full divide-y divide-ink-100 text-sm">
            <thead class="bg-ink-50 text-left text-xs font-bold tracking-wide text-ink-500 uppercase">
                <tr><th class="px-4 py-3">Vacature</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Sollicitaties</th><th class="px-4 py-3">Weergaven</th><th class="px-4 py-3"><span class="sr-only">Acties</span></th></tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($vacancies as $vacancy)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('employer.vacancies.edit', $vacancy) }}" class="font-bold hover:text-brand-700">{{ $vacancy->title }}</a>
                            <p class="text-xs text-ink-500">{{ $vacancy->employment_type->label() }}@if ($vacancy->published_at) · online sinds {{ $vacancy->published_at->locale('nl')->translatedFormat('j M') }}@endif @if ($vacancy->closes_at) · t/m {{ $vacancy->closes_at->locale('nl')->translatedFormat('j M') }}@endif</p>
                        </td>
                        <td class="px-4 py-3"><span @class(['badge', 'bg-emerald-50 text-emerald-800 ring-emerald-200' => $vacancy->status->value === 'published', 'bg-ink-100 text-ink-700 ring-ink-200' => $vacancy->status->value !== 'published'])>{{ $vacancy->status->label() }}</span></td>
                        <td class="px-4 py-3"><a href="{{ route('employer.applications.index', ['vacature' => $vacancy->id]) }}" class="font-semibold hover:text-brand-700">{{ $vacancy->applications_count }}</a></td>
                        <td class="px-4 py-3">{{ $vacancy->views }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('vacancies.show', $vacancy) }}" target="_blank" class="btn-ghost px-2 py-1 text-xs">Bekijk</a>
                                <a href="{{ route('employer.vacancies.edit', $vacancy) }}" class="btn-ghost px-2 py-1 text-xs">Bewerk</a>
                                <form method="POST" action="{{ route('employer.vacancies.status', $vacancy) }}">
                                    @csrf @method('PATCH')
                                    @if ($vacancy->status->value === 'published')
                                        <button name="status" value="closed" class="btn-ghost px-2 py-1 text-xs">Offline halen</button>
                                    @else
                                        <button name="status" value="published" class="btn-ghost px-2 py-1 text-xs text-brand-700">Publiceren</button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-ink-600">Nog geen vacatures. <a href="{{ route('employer.vacancies.create') }}" class="font-bold text-brand-700">Maak je eerste vacature</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-employer-portal>
