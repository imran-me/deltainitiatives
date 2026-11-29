{{--
    Public site layout.
    <x-layouts.public title="About" description="..." :alternates="['en' => url, 'bn' => url]" :json-ld="[...]">
--}}
@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'noindex' => false,
    'newsletter' => true,
    'alternates' => [],
    'jsonLd' => null,
    'solidHeader' => false,
    'ogType' => 'website',
    'breadcrumbs' => null,
])
@php
    $alternates = $alternates ?: hreflang_alternates();
    $siteName = setting('site_name');
    $fullTitle = $title ? $title.' · '.$siteName : $siteName.' — '.setting('site_tagline');
    $metaDescription = \Illuminate\Support\Str::limit(trim(strip_tags($description ?: setting('site_description'))), 158);
    $canonicalUrl = $canonical ?: url()->current();
    $ogImage = $image ?: asset('images/og-default.png');
    $locale = app()->getLocale();
    // OWNER: add 'foundingDate', 'address' and registration once confirmed (spec §10.13).
    $organization = [
        '@context' => 'https://schema.org',
        '@type' => ['Organization', 'ProfessionalService'],
        'name' => $siteName,
        'slogan' => 'Not the wow idea. The one that works.',
        'description' => setting('site_description'),
        'url' => url('/'),
        'logo' => asset('images/logo-square.png'),
        'email' => setting('contact_email'),
        'areaServed' => 'BD',
        'sameAs' => array_values(array_filter([setting('social_linkedin'), setting('social_facebook'), setting('social_x'), setting('social_youtube'), setting('social_instagram')])),
    ];
    if (filled(setting('contact_phone'))) {
        $organization['telephone'] = setting('contact_phone');
    }
    $isHome = request()->routeIs('home', 'bn.home');
    $crumbs = $breadcrumbs;
    if ($crumbs === null && ! $isHome && request()->isMethod('GET')) {
        $path = '';
        $segs = array_values(array_filter(explode('/', trim(request()->path(), '/'))));
        $crumbs = [[$locale === 'bn' ? 'হোম' : 'Home', $locale === 'bn' ? route('bn.home') : url('/')]];
        foreach ($segs as $i => $seg) {
            $path .= '/'.$seg;
            if ($i === 0 && $seg === 'bn') { continue; }
            $crumbs[] = [$i === count($segs) - 1 ? ($title ?: ucfirst($seg)) : ucfirst(str_replace('-', ' ', $seg)), url($path)];
        }
    }
    $breadcrumbLd = $crumbs && count($crumbs) > 1 ? [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]])->all(),
    ] : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @if($noindex || config('app.noindex'))
        <meta name="robots" content="noindex, nofollow">
    @endif
    @foreach($alternates as $hreflang => $href)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
    @endforeach
    @if(isset($alternates['en']))
        <link rel="alternate" hreflang="x-default" href="{{ $alternates['en'] }}">
    @endif

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $title ?: $siteName }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="{{ $locale === 'bn' ? 'bn_BD' : 'en_GB' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0A1F4E">
    @if($verification = setting('google_site_verification'))
        <meta name="google-site-verification" content="{{ $verification }}">
    @endif

    <link rel="alternate" type="application/atom+xml" title="{{ $siteName }} Insights" href="{{ route('insights.feed') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=20261128" type="image/svg+xml">
    <link rel="icon" href="{{ asset('images/favicon-32.png') }}?v=20261128" type="image/png" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=20261128" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=20261128">

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">(function(d){d.classList.add('js');try{var t=localStorage.getItem('di-theme');if(t==='dark'||t==='light'){d.dataset.theme=t}}catch(e){}})(document.documentElement)</script>
    @vite(['resources/css/app.css', 'resources/css/site.css', 'resources/js/app.js', 'resources/js/site.js'])

    @if($isHome)
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($organization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
    @if($breadcrumbLd)
        <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($breadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
    @if($jsonLd)
        <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
    @stack('head')
</head>
<body class="min-h-screen">
    <a href="#main" class="skip">{{ __('core::ui.skip') }}</a>

    @include('core::partials.header', ['solid' => $solidHeader, 'alternates' => $alternates])

    <main id="main" tabindex="-1">
        {{ $slot }}
    </main>

    @include('core::partials.footer', ['newsletter' => $newsletter])

    @stack('scripts')
    @if($beacon = setting('cf_analytics_token'))
        <script defer src="https://static.cloudflareinsights.com/beacon.min.js" data-cf-beacon='{"token": "{{ $beacon }}"}' nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}"></script>
    @endif
</body>
</html>
