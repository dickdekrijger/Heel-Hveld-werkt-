@props(['title', 'heading' => null, 'actions' => null])
<x-portal :title="$title" :heading="$heading" :nav="[
    ['Overzicht', 'employer.dashboard', 'employer.dashboard'],
    ['Vacatures', 'employer.vacancies.index', 'employer.vacancies.*'],
    ['Sollicitaties', 'employer.applications.index', 'employer.applications.*'],
    ['Bedrijfspagina', 'employer.company', 'employer.company*'],
    ['Pakket', 'employer.package', 'employer.package*'],
    ['Cv-database', 'employer.cvs.index', 'employer.cvs.*'],
]">
    <x-slot:actions>{{ $actions ?? '' }}</x-slot:actions>
    {{ $slot }}
</x-portal>
