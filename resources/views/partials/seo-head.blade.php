{{-- SEO-REN-01: the server-rendered head, from the `seo` prop. Shared by app.blade.php and SnapshotGateway, so a page served with a snapshot has exactly the same head. Same keys as SeoHead.vue, so client navigation replaces these tags. --}}
@if ($seo)
    <title data-inertia>{{ $seo['title'] }}</title>
    @if ($seo['description'])
        <meta data-inertia="description" name="description" content="{{ $seo['description'] }}">
    @endif
    <meta data-inertia="robots" name="robots" content="{{ $seo['robots'] }}">
    @if ($seo['canonical'])
        <link data-inertia="canonical" rel="canonical" href="{{ $seo['canonical'] }}">
    @endif
    <meta data-inertia="og:type" property="og:type" content="{{ $seo['og']['type'] }}">
    <meta data-inertia="og:title" property="og:title" content="{{ $seo['og']['title'] }}">
    @if ($seo['og']['description'])
        <meta data-inertia="og:description" property="og:description" content="{{ $seo['og']['description'] }}">
    @endif
    <meta data-inertia="og:url" property="og:url" content="{{ $seo['og']['url'] }}">
    @if ($seo['og']['image'])
        <meta data-inertia="og:image" property="og:image" content="{{ $seo['og']['image'] }}">
        <meta data-inertia="og:image:alt" property="og:image:alt" content="{{ $seo['og']['image_alt'] }}">
    @endif
    <meta data-inertia="og:site_name" property="og:site_name" content="{{ $seo['og']['site_name'] }}">
    <meta data-inertia="og:locale" property="og:locale" content="{{ $seo['og']['locale'] }}">
    <meta data-inertia="twitter:card" name="twitter:card" content="{{ $seo['twitter_card'] }}">
    @foreach ($seo['json_ld'] as $index => $graph)
        <script data-inertia="json-ld-{{ $index }}" type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endforeach
@else
    <title data-inertia>{{ config('app.name') }}</title>
@endif
