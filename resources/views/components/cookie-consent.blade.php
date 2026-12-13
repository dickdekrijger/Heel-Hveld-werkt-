{{-- Cookiemelding. Verschijnt tot de bezoeker kiest; via "Cookie-instellingen" in de footer weer te openen. --}}
@php($chosen = app(\App\Support\MetaPixel::class)->consentChosen())
<section id="cookie-consent" role="region" aria-labelledby="cookie-consent-title"{{ $chosen ? " hidden" : "" }}
    class="fixed inset-x-0 bottom-0 z-50 p-3 sm:p-4">
    <div class="card mx-auto max-w-3xl p-5 shadow-lg sm:p-6">
        <h2 id="cookie-consent-title" class="text-base font-bold text-ink-900">Cookies op {{ $site->name }}</h2>
        <p class="mt-2 text-sm leading-6 text-ink-700">
            We willen graag meten hoe de site gebruikt wordt en hoe onze advertenties op Facebook en Instagram werken.
            Daarvoor gebruiken we cookies van Google en Meta, maar alleen als je dat goed vindt.
            Cookies die nodig zijn om de site te laten werken, zoals voor inloggen, staan altijd aan.
            <a href="{{ route('privacy') }}#cookies" class="font-semibold text-brand-700 underline">Meer in de privacyverklaring</a>.
        </p>
        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
            <button type="button" data-consent="all" class="btn-dark">Alles accepteren</button>
            <button type="button" data-consent="necessary" class="btn-secondary">Alleen noodzakelijk</button>
        </div>
    </div>
</section>
<script>
    (function () {
        var box = document.getElementById('cookie-consent');
        var c = window.hhwConsent || { cookie: 'hhw_consent' };
        function choose(value) {
            var secure = location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = c.cookie + '=' + value + '; Max-Age=31536000; Path=/; SameSite=Lax' + secure;
            var granted = value === 'all' ? 'granted' : 'denied';
            if (typeof gtag === 'function') {
                gtag('consent', 'update', { ad_storage: granted, ad_user_data: granted, ad_personalization: granted, analytics_storage: granted });
            }
            (window.dataLayer = window.dataLayer || []).push({ event: 'consent_update', consent: value });
            if (value === 'all' && window.hhwLoadPixel) {
                window.hhwLoadPixel();
            } else if (value !== 'all' && window.fbq) {
                fbq('consent', 'revoke');
            }
            box.hidden = true;
        }
        box.querySelectorAll('[data-consent]').forEach(function (b) {
            b.addEventListener('click', function () { choose(b.getAttribute('data-consent')); });
        });
        document.querySelectorAll('[data-open-cookie-consent]').forEach(function (b) {
            b.addEventListener('click', function () { box.hidden = false; box.querySelector('button').focus(); });
        });
    })();
</script>
