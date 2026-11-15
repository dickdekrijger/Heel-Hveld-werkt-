<x-admin-portal title="Bedrijven">
    <form method="GET" class="mb-4 flex max-w-md gap-2"><input type="search" name="q" value="{{ request('q') }}" placeholder="Zoek bedrijf" class="input"><button class="btn-dark">Zoek</button></form>
    <div class="overflow-x-auto card">
        <table class="min-w-full divide-y divide-ink-100 text-sm">
            <thead class="bg-ink-50 text-left text-xs font-bold text-ink-500 uppercase"><tr><th class="px-4 py-3">Bedrijf</th><th class="px-4 py-3">Pakket</th><th class="px-4 py-3">Vacatures (online/totaal)</th><th class="px-4 py-3">Actief</th></tr></thead>
            <tbody class="divide-y divide-ink-100">
                @foreach ($companies as $company)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.companies.edit', $company->id) }}" class="font-bold hover:text-brand-700">{{ $company->name }}</a><p class="text-xs text-ink-500">{{ $company->sector?->name }}</p></td>
                        <td class="px-4 py-3">{{ $company->package?->label() ?? '–' }}</td>
                        <td class="px-4 py-3">{{ $company->live_count }} / {{ $company->vacancies_count }}</td>
                        <td class="px-4 py-3">{{ $company->is_active ? 'Ja' : 'Nee' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $companies->links() }}</div>
</x-admin-portal>
