<x-layouts.app title="Nieuw wachtwoord">
    <section class="container-page max-w-md py-12 sm:py-16">
        <h1 class="text-3xl font-extrabold tracking-tight">Nieuw wachtwoord instellen</h1>
        <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5 card p-6 sm:p-8">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-form.input name="email" label="E-mailadres" type="email" :value="$email" required />
            <x-form.input name="password" label="Nieuw wachtwoord" type="password" required autocomplete="new-password" />
            <x-form.input name="password_confirmation" label="Wachtwoord bevestigen" type="password" required autocomplete="new-password" />
            <button class="btn-primary w-full py-3">Wachtwoord opslaan</button>
        </form>
    </section>
</x-layouts.app>
