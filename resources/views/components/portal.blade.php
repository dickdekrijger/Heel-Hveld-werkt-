@props(['title', 'heading' => null, 'nav' => [], 'actions' => null])
<x-layouts.app :title="$title">
    <div class="border-b border-ink-200 bg-white">
        <div class="container-page">
            <div class="flex flex-col gap-3 py-6 sm:flex-row sm:items-center sm:justify-between">
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $heading ?? $title }}</h1>
                @if ($actions && trim((string) $actions) !== '')<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endif
            </div>
            @if ($nav)
                <nav class="-mb-px flex gap-1 overflow-x-auto" aria-label="Portaalmenu">
                    @foreach ($nav as [$label, $route, $pattern])
                        <a href="{{ route($route) }}" @class([
                            'shrink-0 border-b-2 px-3 py-3 text-sm font-semibold whitespace-nowrap',
                            'border-brand-600 text-brand-700' => request()->routeIs($pattern),
                            'border-transparent text-ink-600 hover:text-ink-900' => ! request()->routeIs($pattern),
                        ])>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </div>
    <div class="container-page mt-8">
        {{ $slot }}
    </div>
</x-layouts.app>
