<x-admin-portal title="Bedrijf bewerken" :heading="$company->name">
    <div class="grid gap-8 lg:grid-cols-[1fr_320px]">
        <form method="POST" action="{{ route('admin.companies.update', $company->id) }}" class="space-y-5 card p-6">
            @csrf @method('PUT')
            <x-form.input name="name" label="Naam" :value="$company->name" required />
            <x-form.select name="sector_id" label="Sector" :value="$company->sector_id" placeholder="–" :options="$sectors->pluck('name', 'id')" />
            <x-form.select name="package" label="Pakket" :value="$company->package" placeholder="Geen pakket (pagina offline)" :options="collect(\App\Enums\Package::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])" />
            <label class="flex items-center gap-2.5 text-sm"><input type="checkbox" name="is_active" value="1" class="checkbox" @checked($company->is_active)> Actief (zichtbaar op de site)</label>
            <button class="btn-primary">Opslaan</button>
        </form>
        <aside class="card p-6 text-sm">
            <h2 class="font-extrabold">Gegevens</h2>
            <dl class="mt-3 space-y-2 text-ink-700">
                <div><dt class="text-xs font-bold text-ink-500 uppercase">KvK</dt><dd>{{ $company->kvk_number ?: '–' }}</dd></div>
                <div><dt class="text-xs font-bold text-ink-500 uppercase">E-mail</dt><dd>{{ $company->email ?: '–' }}</dd></div>
                <div><dt class="text-xs font-bold text-ink-500 uppercase">Pakket sinds</dt><dd>{{ $company->package_started_at?->locale('nl')->translatedFormat('j F Y') ?? '–' }}</dd></div>
                <div><dt class="text-xs font-bold text-ink-500 uppercase">Accounts</dt><dd>@forelse ($company->users as $u){{ $u->email }}<br>@empty – @endforelse</dd></div>
            </dl>
            <a href="{{ route('companies.show', $company) }}" target="_blank" class="mt-4 inline-block font-bold text-brand-700">Bekijk pagina <span aria-hidden="true">→</span></a>
        </aside>
    </div>
</x-admin-portal>
