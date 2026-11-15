<x-layouts.app :title="$title">
    <section class="container-page max-w-xl py-20 text-center">
        <h1 class="text-3xl font-extrabold">{{ $heading }}</h1>
        <p class="mt-4 text-ink-600">{{ $body }}</p>
        <a href="{{ route('vacancies.index') }}" class="btn-primary mt-8">Naar de vacatures</a>
    </section>
</x-layouts.app>
