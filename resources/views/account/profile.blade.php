<x-account-portal title="Profiel & cv">
    <div class="grid gap-8 lg:grid-cols-[1fr_360px]">
        <form method="POST" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="space-y-5 card p-6 sm:p-8">
            @csrf @method('PUT')
            <h2 class="text-lg font-extrabold">Je gegevens</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Naam" :value="$user->name" required />
                <x-form.input name="email" label="E-mailadres" type="email" :value="$user->email" required />
                <x-form.input name="phone" label="Telefoon" type="tel" :value="$user->phone" />
                <x-form.input name="postcode" label="Postcode" :value="$user->postcode" />
            </div>
            <x-form.input name="city" label="Woonplaats" :value="$user->city" />
            <x-form.input name="headline" label="Wat voor werk zoek je?" :value="$user->headline" placeholder="Bijv. ervaren timmerman, bijbaan in de zorg" />
            <x-form.textarea name="about" label="Over jou" :value="$user->about" rows="5" />

            <div class="rounded-control bg-ink-50 p-4 ring-1 ring-ink-200">
                <h3 class="text-sm font-extrabold">Cv</h3>
                @if ($user->cv_path)
                    <p class="mt-1 text-sm text-ink-600">Je hebt een cv geüpload. <a href="{{ route('account.cv') }}" class="font-bold text-brand-700">Bekijken</a></p>
                @endif
                <input name="cv" type="file" accept=".pdf,.doc,.docx" class="mt-3 block w-full text-sm file:mr-3 file:rounded-control file:border-0 file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:ring-1 file:ring-ink-200">
                @error('cv')<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror
                <label class="mt-4 flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="cv_searchable" value="1" class="checkbox mt-0.5" @checked(old('cv_searchable', $user->cv_searchable))>
                    <span>Werkgevers uit {{ $site->thePlace() }} mogen mijn cv vinden in de cv-database.</span>
                </label>
            </div>
            <button class="btn-primary">Opslaan</button>
        </form>

        <div class="space-y-6">
            <form method="POST" action="{{ route('account.password') }}" class="space-y-4 card p-6">
                @csrf @method('PUT')
                <h2 class="text-lg font-extrabold">Wachtwoord wijzigen</h2>
                <x-form.input name="current_password" label="Huidig wachtwoord" type="password" bag="password" required />
                <x-form.input name="password" id="new-password" label="Nieuw wachtwoord" type="password" bag="password" required />
                <x-form.input name="password_confirmation" id="new-password-confirm" label="Bevestigen" type="password" bag="password" required />
                <button class="btn-secondary">Wijzigen</button>
            </form>

            @if ($user->cv_path)
                <form method="POST" action="{{ route('account.cv.delete') }}" class="card p-6">
                    @csrf @method('DELETE')
                    <h2 class="font-extrabold">Cv verwijderen</h2>
                    <p class="mt-1 text-sm text-ink-600">Je cv wordt ook uit de cv-database gehaald.</p>
                    <button class="btn-secondary mt-3">Verwijder mijn cv</button>
                </form>
            @endif

            <form method="POST" action="{{ route('account.destroy') }}" class="space-y-4 card p-6" x-data @submit="if (!confirm('Weet je het zeker? Dit kan niet ongedaan worden.')) $event.preventDefault()">
                @csrf @method('DELETE')
                <h2 class="font-extrabold text-brand-700">Account verwijderen</h2>
                <p class="text-sm text-ink-600">Je account, cv en bewaarde vacatures worden verwijderd. Sollicitaties die je al verstuurd hebt blijven bij de werkgever.</p>
                <x-form.input name="password" id="delete-password" label="Wachtwoord ter bevestiging" type="password" bag="delete" required />
                <button class="btn bg-brand-50 text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">Verwijder mijn account</button>
            </form>
        </div>
    </div>
</x-account-portal>
