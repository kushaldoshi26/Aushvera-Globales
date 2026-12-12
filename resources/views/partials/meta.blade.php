<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0c1c2e">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="{{ asset('manifest.json') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">

<!-- Primary Meta Tags -->
<title>@yield('title', 'AUSHVERA — Wellness, Refined by Nature')</title>
<meta name="title" content="@yield('title', 'AUSHVERA — Wellness, Refined by Nature')">
<meta name="description" content="@yield('description', 'Premium Ayurvedic wellness products rooted in ancient botanical wisdom.')">
<meta name="keywords" content="@yield('keywords', 'aushvera, ashvattha, ayurveda, botanical wellness, ayurvedic products, herbal tea, holistic health, natural wellness india')">
<meta name="robots" content="@yield('robots', 'index, follow')">
<meta name="author" content="AUSHVERA">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:site_name" content="AUSHVERA">
<meta property="og:locale" content="en_IN">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:title" content="@yield('title', 'AUSHVERA — Wellness, Refined by Nature')">
<meta property="og:description" content="@yield('description', 'Premium Ayurvedic wellness products rooted in ancient botanical wisdom.')">
<meta property="og:image" content="@yield('og_image', asset('img/gift-set.webp'))">

<!-- Twitter -->
<meta property="twitter:card" content="summary_large_image">
<meta property="twitter:url" content="{{ url()->current() }}">
<meta property="twitter:title" content="@yield('title', 'AUSHVERA — Wellness, Refined by Nature')">
<meta property="twitter:description" content="@yield('description', 'Premium Ayurvedic wellness products rooted in ancient botanical wisdom.')">
<meta property="twitter:image" content="@yield('og_image', asset('img/gift-set.webp'))">

<!-- Canonical -->
<link rel="canonical" href="{{ url()->current() }}">

<!-- Favicon -->
<link rel="icon" type="image/webp" href="{{ asset('img/logo.webp') }}">

<!-- Structured Data -->
@php
    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'AUSHVERA',
        'url' => url('/'),
        'logo' => asset('img/logo.webp'),
    ];
    $siteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'AUSHVERA',
        'url' => url('/'),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => route('products') . '?search={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script type="application/ld+json">{!! json_encode($siteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@yield('structured_data')

@if($gaId = config('services.analytics.google_id'))
@if(preg_match('/^(G|UA|AW|DC)-[A-Z0-9-]+$/i', $gaId))
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', @json($gaId));
</script>
@endif
@endif
