<x-layouts.app title="Registreer je bedrijf">
    <section class="container-page max-w-lg py-12 sm:py-16">
        <p class="eyebrow">Voor werkgevers</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Registreer je bedrijf</h1>
        <p class="mt-2 text-ink-600">Eén account per bedrijf. Daarmee plaats en beheer je al je vacatures.</p>

        <form method="POST" action="{{ route('employer.register') }}" class="mt-8 space-y-5 card p-6 sm:p-8">
            @csrf
            <x-form.input name="company_name" label="Bedrijfsnaam" required autocomplete="organization" />
            <x-form.input name="email" label="E-mailadres" type="email" required hint="Hiermee log je in. Sollicitatiemeldingen gaan ook hierheen." autocomplete="email" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="city" label="Plaats" value="Hardinxveld-Giessendam" />
                <x-form.input name="kvk_number" label="KvK-nummer" inputmode="numeric" maxlength="8" />
            </div>
            <x-form.select name="package" label="Pakket" placeholder="Later kiezen" :value="$selectedPackage?->value"
                :options="collect(\App\Enums\Package::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label().($p->monthlyPrice() ? ' (€ '.$p->monthlyPrice().' p/m)' : ' (op aanvraag)')])"
                hint="Je kunt eerst rondkijken en je vacatures klaarzetten. Je bedrijfspagina gaat online zodra je een pakket kiest." />
            <a href="{{ route('packages') }}" target="_blank" class="-mt-3 inline-block text-xs font-bold text-brand-700 hover:underline">Bekijk de pakketten</a>
            <x-form.input name="password" label="Wachtwoord" type="password" required hint="Minimaal 8 tekens." autocomplete="new-password" />
            <x-form.input name="password_confirmation" label="Wachtwoord bevestigen" type="password" required autocomplete="new-password" />
            <button class="btn-primary w-full py-3">Account aanmaken</button>
        </form>
        <p class="mt-6 text-center text-sm text-ink-600">Heb je al een account? <a href="{{ route('employer.login') }}" class="font-bold text-brand-700 hover:underline">Inloggen</a></p>
    </section>
</x-layouts.app>
