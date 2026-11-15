@props(['title', 'heading' => null])
<x-portal :title="$title" :heading="$heading" :nav="[
    ['Overzicht', 'account.dashboard', 'account.dashboard'],
    ['Profiel & cv', 'account.profile', 'account.profile'],
]">
    {{ $slot }}
</x-portal>
