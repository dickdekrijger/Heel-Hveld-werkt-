<footer class="mt-20 bg-ink-950 text-ink-300">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2 lg:col-span-1">
            <div class="inline-block rounded-card bg-white p-3">
                <img src="{{ $site->logoUrl() }}" alt="{{ $site->name }}" class="h-10 w-auto">
            </div>
            <p class="mt-4 text-sm leading-6">{{ $site->text('footer_text') }}</p>
        </div>
        <div>
            <h2 class="text-sm font-bold text-white">Contact</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @if ($site->phone)<li><a href="tel:{{ $site->phoneHref() }}" class="hover:text-white">{{ $site->phone }}</a></li>@endif
                <li><a href="mailto:{{ $site->contactEmail() }}" class="hover:text-white">{{ $site->contactEmail() }}</a></li>
            </ul>
            @if ($site->street)
                <h2 class="mt-6 text-sm font-bold text-white">Adres</h2>
                <p class="mt-3 text-sm leading-6">{{ $site->street }}<br>{{ $site->postcode }} {{ $site->city }}@if ($site->walk_in_hours)<br><span class="text-ink-400">Inloop: {{ $site->walk_in_hours }}</span>@endif</p>
            @endif
        </div>
        <div>
            <h2 class="text-sm font-bold text-white">Menu</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('vacancies.index') }}" class="hover:text-white">Vacatures</a></li>
                <li><a href="{{ route('companies.index') }}" class="hover:text-white">Bedrijven</a></li>
                <li><a href="{{ route('participate') }}" class="hover:text-white">Meedoen</a></li>
                <li><a href="{{ route('packages') }}" class="hover:text-white">Voor werkgevers</a></li>
                <li><a href="{{ route('about') }}" class="hover:text-white">Over ons</a></li>
                <li><a href="{{ route('privacy') }}" class="hover:text-white">Privacy</a></li>
                <li><button type="button" data-open-cookie-consent class="hover:text-white">Cookie-instellingen</button></li>
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-bold text-white">{{ $site->name }}</h2>
            <p class="mt-3 text-sm leading-6">{{ $site->text('footer_collaboration') }}</p>
            <div class="mt-4 flex flex-col items-start gap-2">
                @foreach (collect($site->partnerList())->where('in_footer', true) as $partner)
                    @if ($partner['website'])<a href="{{ $partner['website'] }}" target="_blank" rel="noopener" @else<span @endif
                        class="inline-flex items-center gap-2 rounded-control bg-white/5 px-3 py-2 text-xs font-semibold text-white {{ $partner['website'] ? 'hover:bg-white/10' : '' }}">
                        @if ($partner['logo_url'])<img src="{{ $partner['logo_url'] }}" alt="" class="size-6 rounded bg-white object-contain">@endif
                        {!! nl2br(e($partner['footer_name'])) !!}
                    @if ($partner['website'])</a>@else</span>@endif
                @endforeach
            </div>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-page py-5 text-xs text-ink-400">© {{ date('Y') }} {{ $site->name }}</div>
    </div>
</footer>
