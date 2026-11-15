<x-layouts.app title="Wachtwoord vergeten">
    <section class="container-page max-w-md py-12 sm:py-16">
        <h1 class="text-3xl font-extrabold tracking-tight">Wachtwoord vergeten?</h1>
        <p class="mt-2 text-ink-600">Vul je e-mailadres in. We sturen je een link om een nieuw wachtwoord in te stellen.</p>
        <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5 card p-6 sm:p-8">
            @csrf
            <x-form.input name="email" label="E-mailadres" type="email" required autofocus />
            <button class="btn-primary w-full py-3">Stuur de link</button>
        </form>
        <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-bold text-brand-700 hover:underline">Terug naar inloggen</a></p>
    </section>
</x-layouts.app>
