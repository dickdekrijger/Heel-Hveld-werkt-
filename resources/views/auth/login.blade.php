<x-layouts.app :title="$employer ? 'Inloggen werkgevers' : 'Inloggen'">
    <section class="container-page max-w-md py-12 sm:py-16">
        @if ($employer)<p class="eyebrow">Werkgeversportaal</p>@endif
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Inloggen</h1>
        <p class="mt-2 text-ink-600">{{ $employer ? 'Log in om je vacatures en sollicitaties te beheren.' : 'Log in om te solliciteren en je sollicitaties te volgen.' }}</p>

        <form method="POST" action="{{ $employer ? route('employer.login') : route('login') }}" class="mt-8 space-y-5 card p-6 sm:p-8">
            @csrf
            <x-form.input name="email" label="E-mailadres" type="email" required autofocus autocomplete="username" />
            <x-form.input name="password" label="Wachtwoord" type="password" required autocomplete="current-password" />
            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="checkbox"> Ingelogd blijven</label>
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-brand-700 hover:underline">Wachtwoord vergeten?</a>
            </div>
            <button class="btn-primary w-full py-3">Inloggen</button>
        </form>

        <div class="mt-6 space-y-2 text-center text-sm text-ink-600">
            @if ($employer)
                <p>Nog geen bedrijfsaccount? <a href="{{ route('employer.register') }}" class="font-bold text-brand-700 hover:underline">Registreer je bedrijf</a></p>
                <p>Werkzoekende? <a href="{{ route('login') }}" class="font-bold text-brand-700 hover:underline">Log hier in</a></p>
            @else
                <p>Nog geen account? <a href="{{ route('register') }}" class="font-bold text-brand-700 hover:underline">Maak er een aan</a></p>
                <p>Werkgever? <a href="{{ route('employer.login') }}" class="font-bold text-brand-700 hover:underline">Log in op het werkgeversportaal</a></p>
            @endif
        </div>
    </section>
</x-layouts.app>
