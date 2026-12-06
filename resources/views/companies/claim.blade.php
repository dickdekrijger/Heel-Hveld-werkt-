<x-layouts.app :title="'Pagina overnemen: '.$company->name" :noindex="true">
    <section class="container-page max-w-lg py-12 sm:py-16">
        <p class="eyebrow">Voor werkgevers</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Neem de pagina van {{ $company->name }} over</h1>
        <p class="mt-2 text-ink-600">Kies een wachtwoord, dan is de pagina van jou. Overnemen is gratis. Stages en vrijwilligerswerk plaats je altijd gratis; een pakket kies je pas als je betaalde vacatures online wilt zetten.</p>

        <form method="POST" action="{{ request()->getRequestUri() }}" class="mt-8 space-y-5 card p-6 sm:p-8">
            @csrf
            <x-form.input name="email" label="E-mailadres" type="email" :value="$email" required hint="Hiermee log je in. Sollicitatiemeldingen gaan ook hierheen." autocomplete="email" />
            <x-form.input name="password" label="Wachtwoord" type="password" required hint="Minimaal 8 tekens." autocomplete="new-password" />
            <x-form.input name="password_confirmation" label="Wachtwoord bevestigen" type="password" required autocomplete="new-password" />
            <x-form.select name="package" label="Pakket" placeholder="Later kiezen"
                :options="collect(\App\Enums\Package::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label().' · '.$p->range().($p->monthlyPrice() ? ' (€ '.$p->monthlyPrice().' p/m)' : ' (op aanvraag)')])"
                hint="Niet verplicht. Zonder pakket kun je je pagina aanvullen en vacatures klaarzetten." />
            <a href="{{ route('packages') }}" target="_blank" class="-mt-3 inline-block text-xs font-bold text-brand-700 hover:underline">Bekijk de pakketten</a>
            <label class="flex items-start gap-3 text-sm text-ink-700">
                <input type="checkbox" name="terms" value="1" class="checkbox mt-0.5" @checked(old('terms'))>
                <span>Kies ik een pakket, dan ga ik akkoord met de voorwaarden en ontvang ik daarvoor een jaarfactuur.</span>
            </label>
            @error('terms')<p class="-mt-3 text-sm font-semibold text-brand-700">{{ $message }}</p>@enderror
            <button class="btn-primary w-full py-3">Pagina overnemen</button>
        </form>
    </section>
</x-layouts.app>
