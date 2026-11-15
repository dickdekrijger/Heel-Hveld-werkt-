<x-admin-portal title="Vacatures">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Zoek vacature" class="input max-w-xs">
        <select name="status" class="input w-auto"><option value="">Alle statussen</option>@foreach (\App\Enums\VacancyStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach</select>
        <button class="btn-dark">Filter</button>
    </form>
    <div class="overflow-x-auto card">
        <table class="min-w-full divide-y divide-ink-100 text-sm">
            <thead class="bg-ink-50 text-left text-xs font-bold text-ink-500 uppercase"><tr><th class="px-4 py-3">Vacature</th><th class="px-4 py-3">Sollicitaties</th><th class="px-4 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-ink-100">
                @foreach ($vacancies as $vacancy)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('vacancies.show', $vacancy) }}" target="_blank" class="font-bold hover:text-brand-700">{{ $vacancy->title }}</a><p class="text-xs text-ink-500">{{ $vacancy->company->name }} · {{ $vacancy->employment_type->label() }} · {{ $vacancy->sector?->name }}</p></td>
                        <td class="px-4 py-3">{{ $vacancy->applications_count }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.vacancies.update', $vacancy->id) }}">@csrf @method('PATCH')
                                <select name="status" class="input w-auto py-1.5" onchange="this.form.submit()">@foreach (\App\Enums\VacancyStatus::cases() as $s)<option value="{{ $s->value }}" @selected($vacancy->status === $s)>{{ $s->label() }}</option>@endforeach</select>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $vacancies->links() }}</div>
</x-admin-portal>
