<x-layouts.app :title="'Solliciteren: '.$vacancy->title">
    <section class="container-page max-w-2xl py-10">
        <a href="{{ route('vacancies.show', $vacancy) }}" class="text-sm font-semibold text-ink-600 hover:text-ink-900"><span aria-hidden="true">←</span> Terug naar de vacature</a>
        <h1 class="mt-4 text-3xl font-extrabold tracking-tight">Solliciteer als {{ $vacancy->title }}</h1>
        <p class="mt-2 text-ink-600">Je sollicitatie gaat rechtstreeks naar <strong>{{ $vacancy->company->name }}</strong>.</p>

        @guest
            <div class="mt-6 rounded-card bg-sky-50 p-4 text-sm text-sky-900 ring-1 ring-sky-200">
                Heb je een account? <a href="{{ route('login') }}" class="font-bold underline">Log in</a> om je cv automatisch mee te sturen en je sollicitaties te volgen. Solliciteren zonder account kan ook.
            </div>
        @endguest

        <form method="POST" action="{{ route('applications.store', $vacancy) }}" enctype="multipart/form-data" class="relative mt-8 space-y-5 card p-6 sm:p-8">
            @csrf
            <x-form.honeypot />
            <x-form.input name="name" label="Naam" :value="$user?->name" required autocomplete="name" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="email" label="E-mailadres" type="email" :value="$user?->email" required autocomplete="email" />
                <x-form.input name="phone" label="Telefoonnummer" type="tel" :value="$user?->phone" autocomplete="tel" />
            </div>
            <x-form.textarea name="motivation" label="Waarom past deze baan bij jou?" rows="6" hint="Een paar zinnen is genoeg. Schrijf gewoon zoals je praat." />

            @if ($user?->cv_path)
                <label class="flex items-center gap-2.5 text-sm font-semibold">
                    <input type="checkbox" name="use_profile_cv" value="1" class="checkbox" checked> Stuur het cv uit mijn account mee
                </label>
                <p class="text-xs text-ink-500">Of upload hieronder een ander cv.</p>
            @endif
            <div>
                <label for="cv" class="label">Cv (pdf of Word, max. 5 MB)</label>
                <input id="cv" name="cv" type="file" accept=".pdf,.doc,.docx" class="block w-full text-sm text-ink-700 file:mr-3 file:rounded-control file:border-0 file:bg-ink-100 file:px-3 file:py-2 file:text-sm file:font-semibold hover:file:bg-ink-200">
                @error('cv')<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror
                <p class="mt-1.5 text-xs text-ink-500">Geen cv? Geen probleem, je motivatie is ook prima.</p>
            </div>

            <label class="flex items-start gap-2.5 text-sm">
                <input type="checkbox" name="consent" value="1" class="checkbox mt-0.5" @checked(old('consent')) required>
                <span>Ik geef toestemming om mijn gegevens met {{ $vacancy->company->name }} te delen voor deze sollicitatie. <a href="{{ route('privacy') }}" class="font-semibold underline" target="_blank">Privacy</a></span>
            </label>
            @error('consent')<p class="text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror

            <button class="btn-primary w-full py-3">Verstuur sollicitatie</button>
        </form>
    </section>
</x-layouts.app>
