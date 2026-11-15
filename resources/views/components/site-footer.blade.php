@php($c = config('hhw.contact'))
<footer class="mt-20 bg-ink-950 text-ink-300">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2 lg:col-span-1">
            <div class="inline-block rounded-card bg-white p-3">
                <img src="{{ asset('images/logo.png') }}" alt="Heel Hardinxveld Werkt" class="h-10 w-auto">
            </div>
            <p class="mt-4 text-sm leading-6">Het vacatureplatform van en voor Hardinxveld-Giessendam. Lokaal werk, lokale bedrijven, dichtbij huis.</p>
        </div>
        <div>
            <h2 class="text-sm font-bold text-white">Contact</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="tel:{{ $c['phone_href'] }}" class="hover:text-white">{{ $c['phone'] }}</a></li>
                <li><a href="mailto:{{ $c['email'] }}" class="hover:text-white">{{ $c['email'] }}</a></li>
            </ul>
            <h2 class="mt-6 text-sm font-bold text-white">Adres</h2>
            <p class="mt-3 text-sm leading-6">{{ $c['street'] }}<br>{{ $c['postal'] }}<br><span class="text-ink-400">Inloop: {{ $c['walk_in'] }}</span></p>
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
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-bold text-white">Heel Hardinxveld Werkt</h2>
            <p class="mt-3 text-sm leading-6">is een samenwerking van de Gemeente Hardinxveld-Giessendam en MUSTANG B.V.</p>
            <div class="mt-4 flex items-center gap-3">
                <span class="inline-flex items-center gap-2 rounded-control bg-white/5 px-3 py-2 text-xs font-semibold text-white">
                    <img src="{{ asset('images/partners/gemeente-hardinxveld-giessendam.png') }}" alt="" class="size-6 rounded">
                    Gemeente Hardinxveld-Giessendam
                </span>
            </div>
            <a href="https://www.mustang.dev" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-2 rounded-control bg-white/5 px-3 py-2 text-xs font-semibold text-white hover:bg-white/10">
                <img src="{{ asset('images/partners/mustang.png') }}" alt="" class="size-6 rounded">
                MUSTANG B.V.
            </a>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-page py-5 text-xs text-ink-400">© {{ date('Y') }} Heel Hardinxveld Werkt</div>
    </div>
</footer>
