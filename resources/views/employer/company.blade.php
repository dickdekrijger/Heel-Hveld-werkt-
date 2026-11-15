<x-employer-portal title="Bedrijfspagina">
    <form method="POST" action="{{ route('employer.company.update') }}" enctype="multipart/form-data" class="grid gap-8 lg:grid-cols-[1fr_320px]">
        @csrf @method('PUT')
        <div class="space-y-5 card p-6 sm:p-8">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Bedrijfsnaam" :value="$company->name" required />
                <x-form.select name="sector_id" label="Sector" :value="$company->sector_id" placeholder="Kies een sector" :options="$sectors->pluck('name', 'id')" />
                <x-form.input name="email" label="Algemeen e-mailadres" type="email" :value="$company->email" />
                <x-form.input name="phone" label="Telefoon" :value="$company->phone" />
                <x-form.input name="website" label="Website" type="url" :value="$company->website" placeholder="https://" />
                <x-form.input name="kvk_number" label="KvK-nummer" :value="$company->kvk_number" />
            </div>
            <div class="grid gap-5 sm:grid-cols-3">
                <x-form.input name="address" label="Adres" :value="$company->address" class="sm:col-span-3" />
                <x-form.input name="postcode" label="Postcode" :value="$company->postcode" hint="Voor ‘werk op fietsafstand’." />
                <x-form.input name="city" label="Plaats" :value="$company->city" required class="sm:col-span-2" />
            </div>
            <x-form.textarea name="about" label="Over het bedrijf" :value="$company->about" rows="8" hint="Vertel wie jullie zijn, wat jullie doen en waarom het fijn werken is." />
            <button class="btn-primary">Opslaan</button>
        </div>
        <aside class="space-y-4">
            <div class="card p-6">
                <h2 class="font-extrabold">Logo</h2>
                <div class="mt-3 flex items-center gap-4">
                    <x-company-logo :company="$company" class="size-20 text-lg" />
                    <input name="logo" type="file" accept="image/*" class="block w-full text-sm file:mr-3 file:rounded-control file:border-0 file:bg-ink-100 file:px-3 file:py-2 file:text-sm file:font-semibold">
                </div>
                @error('logo')<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror
                <p class="mt-2 text-xs text-ink-500">Vierkant werkt het best, max. 2 MB.</p>
            </div>
            <div class="card p-6 text-sm text-ink-600">
                Status: @if ($company->isListed())<strong class="text-emerald-700">online</strong> · <a href="{{ route('companies.show', $company) }}" target="_blank" class="font-bold text-brand-700">bekijken</a>@else<strong class="text-amber-700">nog niet online</strong> (kies een pakket)@endif
            </div>
        </aside>
    </form>
</x-employer-portal>
