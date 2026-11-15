<x-layouts.app title="Account aanmaken">
    <section class="container-page max-w-md py-12 sm:py-16">
        <h1 class="text-3xl font-extrabold tracking-tight">Maak een account</h1>
        <p class="mt-2 text-ink-600">Solliciteer sneller, bewaar vacatures, volg bedrijven en laat werkgevers uit {{ $site->thePlace() }} jou vinden.</p>

        <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="mt-8 space-y-5 card p-6 sm:p-8">
            @csrf
            <x-form.input name="name" label="Naam" required autocomplete="name" />
            <x-form.input name="email" label="E-mailadres" type="email" required autocomplete="email" />
            <x-form.input name="postcode" label="Postcode" hint="Zo laten we zien wat er op fietsafstand ligt." autocomplete="postal-code" />
            <x-form.input name="password" label="Wachtwoord" type="password" required hint="Minimaal 8 tekens." autocomplete="new-password" />
            <x-form.input name="password_confirmation" label="Wachtwoord bevestigen" type="password" required autocomplete="new-password" />
            <div>
                <label for="cv" class="label">Cv (optioneel)</label>
                <input id="cv" name="cv" type="file" accept=".pdf,.doc,.docx" class="block w-full text-sm file:mr-3 file:rounded-control file:border-0 file:bg-ink-100 file:px-3 file:py-2 file:text-sm file:font-semibold">
                @error('cv')<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-start gap-2.5 text-sm">
                <input type="checkbox" name="cv_searchable" value="1" class="checkbox mt-0.5" @checked(old('cv_searchable'))>
                <span>Werkgevers uit {{ $site->thePlace() }} mogen mijn cv vinden in de cv-database. Dit kun je altijd weer uitzetten.</span>
            </label>
            <button class="btn-primary w-full py-3">Account aanmaken</button>
        </form>
        <p class="mt-6 text-center text-sm text-ink-600">Heb je al een account? <a href="{{ route('login') }}" class="font-bold text-brand-700 hover:underline">Inloggen</a></p>
    </section>
</x-layouts.app>
