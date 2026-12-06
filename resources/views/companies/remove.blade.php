<x-layouts.app :title="'Pagina weghalen: '.$company->name" :noindex="true">
    <section class="container-page max-w-xl py-20 text-center">
        @if ($done)
            <h1 class="text-3xl font-extrabold">De pagina is al weggehaald</h1>
            <p class="mt-4 text-ink-600">De pagina van {{ $company->name }} staat niet online en we benaderen je niet meer.</p>
        @else
            <h1 class="text-3xl font-extrabold">Pagina van {{ $company->name }} weghalen?</h1>
            <p class="mt-4 text-ink-600">We halen de pagina meteen offline en benaderen je daarna niet meer over {{ $site->name }}.</p>
            <form method="POST" action="{{ request()->getRequestUri() }}" class="mt-8">
                @csrf
                <button class="btn-primary">Ja, haal de pagina weg</button>
            </form>
        @endif
        <a href="{{ route('vacancies.index') }}" class="mt-6 inline-block text-sm font-bold text-brand-700 hover:underline">Naar de vacatures</a>
    </section>
</x-layouts.app>
