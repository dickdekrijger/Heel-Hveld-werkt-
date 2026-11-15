@props(['title', 'heading' => null])
<x-portal :title="$title" :heading="$heading" :nav="[
    ['Overzicht', 'admin.dashboard', 'admin.dashboard'],
    ['Bedrijven', 'admin.companies.index', 'admin.companies.*'],
    ['Vacatures', 'admin.vacancies.index', 'admin.vacancies.*'],
    ['Meedoen-aanvragen', 'admin.participation.index', 'admin.participation.*'],
    ['Berichten', 'admin.messages.index', 'admin.messages.*'],
]">
    {{ $slot }}
</x-portal>
