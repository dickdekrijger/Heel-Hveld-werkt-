@props(['title', 'eyebrow' => null, 'intro' => null])
<section class="border-b border-ink-200 bg-white">
    <div class="container-page py-10 sm:py-14">
        @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="mt-2 max-w-3xl text-3xl font-extrabold tracking-tight text-ink-950 sm:text-4xl">{{ $title }}</h1>
        @if ($intro)<p class="mt-4 max-w-2xl text-base leading-7 text-ink-600 sm:text-lg">{{ $intro }}</p>@endif
        {{ $slot }}
    </div>
</section>
