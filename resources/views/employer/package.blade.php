<x-employer-portal title="Pakket">
    <p class="max-w-2xl text-ink-600">Kies het pakket dat past bij het aantal vacatures dat je per jaar plaatst. Vrijwilligersfuncties en stages zijn bij elk pakket gratis. Je betaalt op factuur achteraf.</p>
    @error('package')<div class="mt-4 rounded-card bg-amber-50 p-4 text-sm font-semibold text-amber-900 ring-1 ring-amber-200">{{ $message }}</div>@enderror

    <form method="POST" action="{{ route('employer.package.update') }}" class="mt-6">
        @csrf @method('PUT')
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach (array_filter(\App\Enums\Package::cases(), fn ($p) => $p !== \App\Enums\Package::Custom) as $package)
                <label class="relative cursor-pointer card p-6 has-checked:ring-2 has-checked:ring-brand-600">
                    <input type="radio" name="package" value="{{ $package->value }}" class="absolute top-6 right-6 text-brand-600 focus:ring-brand-600" @checked(old('package', $company->package?->value) === $package->value)>
                    <span class="block text-lg font-extrabold">{{ $package->label() }}</span>
                    <span class="block text-sm text-ink-600">{{ $package->range() }}</span>
                    <span class="mt-3 block"><span class="text-3xl font-extrabold">€ {{ $package->monthlyPrice() }}</span> <span class="text-sm text-ink-500">per maand, ex btw</span></span>
                    <span class="mt-2 block text-xs text-ink-500">{{ $package->hasCvDatabase() ? 'Inclusief toegang tot de cv-database' : 'Zonder cv-database' }}</span>
                    @if ($company->package === $package)<span class="mt-3 inline-block badge bg-emerald-50 text-emerald-800 ring-emerald-200">Huidig pakket</span>@endif
                </label>
            @endforeach
        </div>
        <p class="mt-4 text-sm text-ink-600">Meer dan 25 vacatures? <a href="mailto:{{ config('hhw.contact.email') }}?subject=Vacaturepakket%20op%20maat" class="font-bold text-brand-700">Vraag een pakket op maat aan</a>.</p>
        <label class="mt-6 flex items-start gap-2.5 text-sm">
            <input type="checkbox" name="terms" value="1" class="checkbox mt-0.5" required>
            <span>Ik ga akkoord met een looptijd van 1 jaar met automatische verlenging, facturatie jaarlijks vooraf. Prijzen exclusief btw.</span>
        </label>
        @error('terms')<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror
        <button class="btn-primary mt-5">Pakket activeren</button>
    </form>
</x-employer-portal>
