<!doctype html>
@php
    $websiteTheme = $websiteThemePreview ?? \App\Support\XkarWebsiteThemes::active();
    $websiteColorMode = \App\Support\XkarWebsiteThemes::THEMES[$websiteTheme]['mode'];
@endphp
<html lang="en" data-xkar-theme-surface="website" data-xkar-palette="{{ $websiteTheme }}" data-xkar-theme="{{ $websiteColorMode }}">
<head>
    <?php $xkarWebsiteDesign = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'website_design')->value('value') ?? 'current'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $xkarDescription = ($entry->seo_description ?? null) ?: (($entry->summary ?? null)
            ?: (\Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'site_description')->value('value') ?: 'XKAR builds websites, business applications, and hosting tools.'));
        $xkarSocialTitle = ($entry->seo_title ?? null) ?: ($entry->title ?? 'XKAR');
    @endphp
    <meta name="description" content="{{ $xkarDescription }}">
    <meta property="og:title" content="{{ $xkarSocialTitle }}">
    <meta property="og:description" content="{{ $xkarDescription }}">
    @if (empty($preview) && !empty($entry->published) && !empty($entry->kind))
        @php
            $xkarCanonicalPath = \App\Support\XkarPublishing::path($entry);
        @endphp
        @if ($xkarCanonicalPath)
            <link rel="canonical" href="{{ url($xkarCanonicalPath) }}">
            <meta property="og:url" content="{{ url($xkarCanonicalPath) }}">
        @endif
    @endif
    @if (!empty($entry->cover_path))
        <meta property="og:image" content="{{ route('xkar.publishing.image', $entry->cover_path) }}">
    @endif
    <title>@yield('title', 'Home') | XKAR</title>
    <link rel="stylesheet" href="/xkar-home-v5.css?v=20261126-3">
    <link rel="stylesheet" href="/xkar-website-theme.css?v=20261126-2">
    @if (request()->routeIs('home', 'xkar.layout.frame'))
        <script src="/xkar-nav-v5.js" defer></script>
    @endif
    <link rel="icon" type="image/svg+xml" href="/xkar-favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&amp;family=Manrope:wght@700..800&amp;display=swap">
    <link rel="stylesheet" href="/xkar-typography-v1.css">
    <link rel="stylesheet" href="/xkar-back-to-top.css">
    <script src="/xkar-back-to-top.js" defer></script>
    @stack('xkar-public-head')
    <link rel="stylesheet" href="/xkar-public-menu.css">
    <script src="/xkar-public-menu.js" defer></script>
    <link rel="stylesheet" href="{{ asset('xkar-bottom-nav-five-tabs-type.css') }}">
    <script src="{{ asset('xkar-bottom-nav-v2.js') }}" defer></script>
    @if (request()->routeIs('home', 'xkar.layout.frame'))
        <link rel="stylesheet" href="/xkar-mobile-section-spacing-30.css">
    @endif
    @if (request()->is('stories', 'portfolio'))
        <link rel="stylesheet" href="/xkar-listing-typography-v1.css">
    @endif
    <style>
        #xkar-header-logo { background: transparent; filter: none; }
        html[data-xkar-theme="dark"] #xkar-header-logo {
            background: #fff;
        }
    </style>
    <link rel="stylesheet" href="/xkar-thumbnails.css?v=1">
    <script src="{{ asset('xkar-public-nav-active.js') }}?v=1" defer></script>
<link rel="stylesheet" href="{{ asset('xkar-mobile-nav-swipe.css') }}?v=pinned-layouts-1">
@php
    $mobileMenuSettings = \App\Support\XkarPublicMenu::settings();
@endphp
    <meta name="xkar-mobile-nav-scroll" content="{{ ($mobileMenuSettings['mobile_scroll'] ?? true) ? 'on' : 'off' }}"
        data-layout="{{ $mobileMenuSettings['mobile_scroll_layout'] ?? 'home' }}"
        data-account-url="{{ \App\Support\XkarUserDashboard::accountUrl() }}">
<script src="{{ asset('xkar-mobile-nav-swipe.js') }}?v=account-dashboard-1" defer></script>
    <link rel="stylesheet" href="{{ asset('xkar-menu-layouts.css') }}?v=mobile-nav-slots-2">
    <script src="{{ asset('xkar-menu-layouts.js') }}?v=bottom-bar-styles-1" defer></script>
    @if (request()->routeIs('dashboard'))
        <link rel="stylesheet" href="{{ asset('xkar-account-active.css') }}?v=1">
        <script src="{{ asset('xkar-account-active.js') }}?v=1" defer></script>
    @endif
    <?php
    if (request()->routeIs('home', 'xkar.layout.frame') && array_key_exists((string) request()->query('xkar_design_preview', ''), config('xkar-website-variants', []))
        && request()->hasValidSignature()
        && auth()->check()
        && (string) auth()->id() === (string) \Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'admin_user_id')->value('value')) {
        $xkarWebsiteDesign = (string) request()->query('xkar_design_preview');
    }
    ?>
    @if ($xkarWebsiteDesign === 'web-engineering')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Plus+Jakarta+Sans:wght@600;700;800&amp;display=swap">
        <link rel="stylesheet" href="{{ asset('xkar-web-engineering.css') }}?v=1">
    @endif
    @if ($xkarWebsiteDesign !== 'web-engineering' && isset(config('xkar-website-variants', [])[$xkarWebsiteDesign]))
        <link rel="stylesheet" href="{{ asset('xkar-five-theme-variants.css') }}?v=2">
    @endif
    @guest
        <link rel="stylesheet" href="{{ asset('xkar-account-login.css') }}?v=same-dialog-1">
        <script src="{{ asset('xkar-account-login.js') }}?v=same-dialog-1" defer></script>
    @endguest
    @if (request()->routeIs('dashboard'))
        <link rel="stylesheet" href="{{ asset('xkar-member-dashboard.css') }}?v=1">
    @endif
    <link rel="stylesheet" href="{{ asset('xkar-main-mobile-navigation.css') }}?v=1">
</head>
<body data-xkar-website-design="{{ $xkarWebsiteDesign }}" data-xkar-variant="{{ $xkarWebsiteDesign }}">
<a class="skip" href="#main">Skip to content</a>
<header>
    <div class="wrap bar">
        <a class="logo" href="/"><img id="xkar-header-logo" src="/xkar-header-logo-primary.svg" alt="XKAR home" width="132" height="51"></a>
        @include('xkar-cms.public-nav')
        @include('xkar-cms.menu-layouts', ['headerMenu' => true])
    </div>
</header>
@php
    $mobileMenuSettings = $mobileMenuSettings ?? \App\Support\XkarPublicMenu::settings();
@endphp
@include('xkar-cms.menu-layouts')
<main id="main">
    @yield('content')
</main>
<footer><div class="wrap bar"><a class="logo" href="/">XKAR<span>.</span></a><p>&copy; {{ date('Y') }} XKAR</p></div></footer>
<button class="xkar-back-to-top" type="button" aria-label="Back to top" title="Back to top" hidden>
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 19V5m-6 6 6-6 6 6"/>
    </svg>
</button>
@include('xkar-cms.bottom-nav')
    @include('xkar-cms.account-login')
</body>
</html>
