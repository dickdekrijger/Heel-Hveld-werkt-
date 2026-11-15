@php($partners = $site->partnerList())
<section class="container-page mt-20">
    <div class="max-w-2xl">
        <p class="eyebrow">Wie staan erachter</p>
        <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $site->text('partners_intro') }}</h2>
    </div>
    <div @class(['mt-8 grid gap-4', 'md:grid-cols-3' => count($partners) % 3 === 0, 'md:grid-cols-2' => count($partners) % 3 !== 0])>
        @foreach ($partners as $partner)
            @php($tag = $partner['website'] ? 'a' : 'div')
            <{{ $tag }} @if ($partner['website']) href="{{ $partner['website'] }}" target="_blank" rel="noopener" @endif class="card p-6 {{ $partner['website'] ? 'transition hover:ring-brand-300' : '' }}">
                @if ($partner['logo_url'])
                    <img src="{{ $partner['logo_url'] }}" alt="" class="size-12 rounded-control object-contain">
                @else
                    <span class="inline-flex size-12 items-center justify-center rounded-control bg-brand-600 text-on-brand">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6"/></svg>
                    </span>
                @endif
                <h3 class="mt-4 font-extrabold">{{ $partner['name'] }}</h3>
                @if ($partner['role'])<p class="text-xs font-bold tracking-wide text-brand-600 uppercase">{{ $partner['role'] }}</p>@endif
                @if ($partner['description'])<p class="mt-3 text-sm leading-6 text-ink-600">{{ $partner['description'] }}</p>@endif
            </{{ $tag }}>
        @endforeach
    </div>
</section>
