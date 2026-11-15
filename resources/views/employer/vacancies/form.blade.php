@php($editing = $vacancy->exists)
<x-employer-portal :title="$editing ? 'Vacature bewerken' : 'Nieuwe vacature'">
    <form method="POST" action="{{ $editing ? route('employer.vacancies.update', $vacancy) : route('employer.vacancies.store') }}" class="grid gap-8 lg:grid-cols-[1fr_320px]">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="space-y-5 card p-6 sm:p-8">
            <x-form.input name="title" label="Functietitel" :value="$vacancy->title" required placeholder="Bijv. Ervaren timmerman" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.select name="employment_type" label="Soort werk" :value="$vacancy->employment_type" required
                    :options="collect(\App\Enums\EmploymentType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label().($t->isFree() ? ' (gratis)' : '')])" />
                <x-form.select name="sector_id" label="Sector" :value="$vacancy->sector_id" required placeholder="Kies een sector" :options="$sectors->pluck('name', 'id')" />
                <x-form.input name="hours_min" label="Uren per week (min.)" type="number" min="1" max="60" :value="$vacancy->hours_min" />
                <x-form.input name="hours_max" label="Uren per week (max.)" type="number" min="1" max="60" :value="$vacancy->hours_max" />
                <x-form.input name="salary_min" label="Salaris per maand vanaf (€)" type="number" min="0" :value="$vacancy->salary_min" hint="Optioneel, bruto." />
                <x-form.input name="salary_max" label="Salaris per maand tot (€)" type="number" min="0" :value="$vacancy->salary_max" />
                <x-form.input name="location" label="Werklocatie" :value="$vacancy->location" required />
                <x-form.input name="postcode" label="Postcode werklocatie" :value="$vacancy->postcode" hint="Leeg = adres van je bedrijf." />
            </div>
            <x-form.textarea name="description" label="Omschrijving" :value="$vacancy->description" rows="16" required
                hint="Tip: gebruik ## voor een tussenkop (bijv. ## Wie zoeken wij?) en - voor een opsomming." />
        </div>
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="space-y-4 card p-6">
                <h2 class="font-extrabold">Solliciteren</h2>
                <x-form.input name="apply_email" label="Meldingen naar" type="email" :value="$vacancy->apply_email" hint="Leeg = je account-e-mailadres." />
                <x-form.input name="apply_phone" label="Telefoon voor vragen" :value="$vacancy->apply_phone" />
                <x-form.input name="apply_url" label="Externe sollicitatielink" type="url" :value="$vacancy->apply_url" hint="Optioneel. Dan gaat ‘Solliciteer direct’ naar jullie eigen site." />
                <x-form.input name="closes_at" label="Reageren kan tot" type="date" :value="$vacancy->closes_at?->toDateString()" />
            </div>
            <div class="flex flex-col gap-2 card p-6">
                @if ($vacancy->status?->value !== 'published')
                    <button name="action" value="publish" class="btn-primary">Opslaan en publiceren</button>
                    <button name="action" value="draft" class="btn-secondary">Opslaan als concept</button>
                @else
                    <button name="action" value="save" class="btn-primary">Wijzigingen opslaan</button>
                @endif
                @if ($editing)<a href="{{ route('vacancies.show', $vacancy) }}" target="_blank" class="btn-ghost">Voorbeeld bekijken</a>@endif
            </div>
        </aside>
    </form>
    @if ($editing)
        <form method="POST" action="{{ route('employer.vacancies.destroy', $vacancy) }}" class="mt-6" x-data @submit="if (!confirm('Vacature en bijbehorende sollicitaties verwijderen?')) $event.preventDefault()">
            @csrf @method('DELETE')
            <button class="text-sm font-semibold text-brand-700 hover:underline">Vacature verwijderen</button>
        </form>
    @endif
</x-employer-portal>
