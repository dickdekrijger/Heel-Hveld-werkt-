{{-- Consent Mode, Meta-pixel en Google Tag Manager. Hoort in de <head>, vóór alle andere scripts. --}}
@php
    $pixel = app(\App\Support\MetaPixel::class);
    $consent = $pixel->consentGiven();
    $events = $pixel->pullBrowserEvents();
    $gtm = $site->gtm_id ?: config('hhw.gtm_id');
@endphp
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    // Standaard staat alles uit tot de bezoeker kiest (Google Consent Mode v2).
    gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied', wait_for_update: 500 });
    @if ($consent)
        gtag('consent', 'update', { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted', analytics_storage: 'granted' });
    @endif
    window.hhwConsent = { cookie: @js(config('hhw.consent_cookie')), pixelId: @js($pixel->pixelId()), events: @js($events) };
    window.hhwLoadPixel = function () {
        var c = window.hhwConsent;
        if (!c.pixelId || window.fbq) return;
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', c.pixelId);
        fbq('track', 'PageView');
        c.events.forEach(function (e) { fbq('track', e.event, e.params, { eventID: e.id }); });
        c.events = [];
    };
    @if ($consent)
        window.hhwLoadPixel(); // toestemming gegeven
    @endif
</script>
@if ($gtm)
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($gtm));</script>
@endif
