<!DOCTYPE html>
{{-- Public root (ARC-008). Light only, no dark-mode script (DEC-28); the admin uses admin.blade.php. --}}
@php($seo = $page['props']['seo'] ?? null)
@php($motionOff = ! ($page['props']['ui']['motion']['animations'] ?? true))
{{-- Settings → Scripts (12.1): custom tags load only for visitors who accepted marketing cookies, or when the banner is off (SEO-PERF-013). --}}
@php($customScripts = ! ($page['props']['ui']['cookies']['enabled'] ?? true) || ($page['props']['ui']['consent']['marketing'] ?? false))
@php($favicon = \App\Support\Settings\SharedSettings::favicon())
{{-- NFR-SEC-13: inline scripts and styles run only with the response's CSP nonce (SecurityHeaders). --}}
@php($nonce = \Illuminate\Support\Facades\Vite::cspNonce())
{{-- MOT-R03: `data-reduce-motion` = Settings → Motion off, or the visitor's footer choice (script below, before first paint). --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($motionOff) data-reduce-motion @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @unless ($motionOff)
            <script @if ($nonce) nonce="{{ $nonce }}" @endif>try{if(localStorage.getItem('gc.reduce-motion')==='1')document.documentElement.setAttribute('data-reduce-motion','')}catch(e){}</script>
        @endunless

        {{-- HERO-030/031: the LCP image, first load only (not managed by <Head>). --}}
        @foreach ($seo['preload'] ?? [] as $preload)
            <link rel="preload" as="image" imagesrcset="{{ $preload['srcset'] }}" imagesizes="{{ $preload['sizes'] }}" type="{{ $preload['type'] }}" fetchpriority="high" @if ($preload['media']) media="{{ $preload['media'] }}" @endif>
        @endforeach

        {{-- Settings → General → Favicon replaces the built-in icons once chosen. --}}
        @if ($favicon)
            <link rel="icon" href="{{ $favicon['href'] }}" type="{{ $favicon['type'] }}">
            <link rel="apple-touch-icon" href="{{ $favicon['href'] }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
            <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @endif

        @fonts

        {{-- CMP-FOOT-01: footer menu disclosures stay open without JavaScript. --}}
        {{-- HERO-042/043: below 768 px the hero search form replaces its sheet trigger. --}}
        <noscript><style @if ($nonce) nonce="{{ $nonce }}" @endif>.footer-collapsible { display: flex !important; } @media (max-width: 767px) { .project-search-form { display: block !important; } .project-search-trigger { display: none !important; } }</style></noscript>

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])

        {{-- SEO-REN-01: the head comes from the `seo` prop; the partial is shared with SnapshotGateway (SEO-REN-03). --}}
        <x-inertia::head>
            @include('partials.seo-head', ['seo' => $seo])
        </x-inertia::head>

        @if ($customScripts)
            {!! \App\Support\Settings\ScriptSnippet::render(\App\Support\Settings\Settings::get('scripts', 'head_html')) !!}
        @endif
    </head>
    <body class="bg-background font-sans text-foreground antialiased">
        <x-inertia::app />

        @if ($customScripts)
            {!! \App\Support\Settings\ScriptSnippet::render(\App\Support\Settings\Settings::get('scripts', 'body_end_html')) !!}
        @endif
    </body>
</html>
