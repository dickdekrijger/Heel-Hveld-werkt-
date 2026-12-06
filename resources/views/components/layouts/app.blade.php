@props(['title' => null, 'description' => null, 'bare' => false, 'noindex' => false])
<!DOCTYPE html>
<html lang="nl" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' | '.$site->name : $site->name.' | Vind jouw volgende baan' }}</title>
    <meta name="description" content="{{ $description ?? $site->text('footer_text') }}">
    @if ($noindex)<meta name="robots" content="noindex, follow">@endif
    <meta property="og:site_name" content="{{ $site->name }}">
    <meta property="og:title" content="{{ $title ?? 'Werk vinden, dicht bij huis' }}">
    <meta property="og:description" content="{{ $description ?? $site->text('home_intro') }}">
    <meta property="og:image" content="{{ $site->logoUrl() }}">
    <link rel="icon" href="{{ $site->faviconUrl() }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="{{ $site->brandColor() }}">
    {{ $head ?? '' }}
    @if ($site->gtm_id ?: config('hhw.gtm_id'))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($site->gtm_id ?: config('hhw.gtm_id')));</script>
    @endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $site->brandCss() !!}</style>
    @livewireStyles
</head>
<body class="flex min-h-full flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Naar de inhoud</a>

    @unless ($bare)
        <x-site-header />
    @endunless

    <x-flash />

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    @unless ($bare)
        <x-site-footer />
    @endunless

    @livewireScripts
</body>
</html>
