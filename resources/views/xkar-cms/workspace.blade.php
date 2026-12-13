<!doctype html>
<html data-xkar-theme-surface="admin" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration') | XKAR</title>
    <link rel="stylesheet" href="/xkar-admin-workspace.css">
    <link rel="stylesheet" href="/xkar-admin-theme.css?v=20261126-2">
    <script src="/xkar-admin-theme-modal.js?v=20261127-theme-modal"></script>
    @stack('xkar-cms-head')
    <link id="xkar-admin-style-anchor" rel="stylesheet" href="/xkar-admin-polish-v1.css">
    <link rel="stylesheet" href="/xkar-category-nav.css?v=20261126-2">
    <link rel="stylesheet" href="/xkar-admin-header-v2.css">
    <script src="/xkar-admin-rail.js" defer></script>
    <link rel="stylesheet" href="/xkar-admin-rail.css">
    <script src="/xkar-cms-list.js?v=touch-reorder-1" defer></script>
    <script src="/xkar-auto-slug-v2.js?v=20261126" defer></script>
    <script src="/xkar-publishing.js?v=20261128-content" defer></script>
    <script src="{{ asset('xkar-editor-recovery.js') }}?v=1" defer></script>
    <script src="/xkar-story-modal.js?v=20261126" defer></script>
    <script src="{{ asset('xkar-content-list.js') }}?v=14" defer></script>
    <link rel="stylesheet" href="{{ asset('xkar-content-list.css') }}?v=16">
    <script src="/xkar-admin-navigation.js?v=module-menu-1" defer></script>
    <link rel="stylesheet" href="/xkar-thumbnails.css?v=1">
    <script src="/xkar-thumbnail-editor.js?v=1" defer></script>
    <link rel="stylesheet" href="/xkar-admin-mobile-drawer.css?v=1">
    <script src="/xkar-admin-mobile-drawer.js?v=1" defer></script>
    <script src="{{ asset('xkar-menu-layout-editor.js') }}?v=mobile-link-modal-1" defer></script>
<link rel="stylesheet" href="/xkar-cms-list.css?v=touch-reorder-1">
    <link rel="stylesheet" href="{{ asset('xkar-web-engineering-gallery.css') }}?v=theme-grid-2">
    <script src="{{ asset('xkar-web-engineering-gallery.js') }}?v=shared-grid-3" defer></script>
    <link rel="stylesheet" href="{{ asset('xkar-five-theme-variants.css') }}?v=2">
    @if (request()->routeIs('xkar.admin.appearance') || request()->is('admin/appearance'))
        <link rel="stylesheet" href="{{ asset('legacy-theme-thumbnails.css') }}?v=1">
        <script src="{{ asset('legacy-theme-thumbnails.js') }}?v=1" defer></script>
    @endif
    <link rel="stylesheet" href="{{ asset('xkar-theme-card-controls.css') }}?v=1">
    <script src="{{ asset('xkar-theme-card-controls.js') }}?v=1" defer></script>
    <link rel="stylesheet" href="{{ asset('xkar-menu-catalogue.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('xkar-admin-scroll-tabs.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('xkar-menu-drag.css') }}?v=live-menu-reorder-1">
    <script src="{{ asset('xkar-menu-drag.js') }}?v=live-menu-reorder-1" defer></script>
    <link rel="stylesheet" href="{{ asset('xkar-main-mobile-navigation.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('xkar-inline-menu-drag.css') }}?v=1">
    <style>.xkar-menu-titlebar{display:flex;align-items:center;justify-content:space-between;gap:1rem}</style>
<style>form:has(select[name="mobile_mode"] option:checked:not([value="bottom"])) .xkar-bottom-bar-style-field { display: none; }</style>
    <style>
        .xkar-menu-icon-picker { display: flex; align-items: center; gap: .45rem; }
        .xkar-menu-icon-picker svg { flex: none; }
        .xkar-menu-icon-picker input { width: 9rem; }
        .xkar-menu-icon-picker button { white-space: nowrap; }
        #xkar-menu-icon-dialog {
            width: min(56rem, calc(100% - 2rem));
            max-height: calc(100dvh - 2rem);
            box-sizing: border-box;
            padding: 1rem;
            border: 1px solid var(--admin-border, #cbd5e1);
            border-radius: .8rem;
            background: var(--admin-surface, Canvas);
            color: var(--admin-ink, CanvasText);
        }
        #xkar-menu-icon-dialog[open] {
            display: grid;
            grid-template-rows: auto auto auto minmax(0, 1fr);
            overflow: hidden;
        }
        .xkar-icon-results {
            max-block-size: 22rem;
            overflow-y: auto;
            overscroll-behavior-y: contain;
            scrollbar-gutter: stable;
            padding: .2rem;
        }
        #xkar-menu-icon-dialog::backdrop { background: rgb(15 23 42 / 55%); }
        .xkar-icon-dialog-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
        .xkar-icon-dialog-header h2 { margin: 0; }
        #xkar-menu-icon-search { display: block; width: 100%; box-sizing: border-box; margin-block: .25rem .75rem; }
        .xkar-icon-gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(7rem, 1fr)); gap: .4rem; }
        .xkar-icon-gallery button[data-menu-icon-choice] {
            display: grid;
            place-items: center;
            gap: .25rem;
            width: 100%;
            min-height: 3.25rem;
            background: transparent;
            border: 0;
            box-shadow: none;
        }
        .xkar-icon-gallery button[data-menu-icon-choice]:hover,
        .xkar-icon-gallery button[data-menu-icon-choice][aria-pressed="true"] {
            background: color-mix(in srgb, currentColor 9%, transparent);
        }
        .xkar-icon-gallery button[data-menu-icon-choice]:focus-visible { outline: 2px solid currentColor; }
        .xkar-icon-gallery button[data-menu-icon-choice][hidden] { display: none; }
    </style>
    <link rel="stylesheet" href="{{ asset('xkar-panel-refinement.css') }}?v=title-spacing-1">
    <script src="{{ asset('xkar-panel-refinement.js') }}?v=3" defer></script>
    <style>
        .xkar-navigation-editor [data-menu-row] [hidden] { display: none !important; }
        .xkar-navigation-table .xkar-menu-destination > [data-menu-source-mode] { flex: none; min-inline-size: 5.5rem; }
        .xkar-navigation-editor [data-menu-auto-label] { display: block; margin-block-start: .3rem; }
    </style>
<style>
    .xkar-sidebar-modules-label {
        display: block;
        margin-block-start: .75rem;
        padding-inline: .75rem;
        color: var(--admin-muted, #52617a);
        font-size: .75rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    .xkar-icon-rail #xkar-admin-sidebar .xkar-sidebar-modules-label { display: none; }
    #xkar-admin-sidebar .xkar-module-menu > summary {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .65rem .75rem;
        border-radius: .5rem;
        list-style: none;
        cursor: pointer;
    }
    #xkar-admin-sidebar .xkar-module-menu > summary::-webkit-details-marker { display: none; }
    #xkar-admin-sidebar .xkar-module-menu > summary::after {
        content: "";
        margin-inline-start: auto;
        width: .35rem;
        height: .35rem;
        border: solid currentColor;
        border-width: 0 1px 1px 0;
        transform: rotate(-45deg);
    }
    #xkar-admin-sidebar .xkar-module-menu[open] > summary::after { transform: rotate(45deg); }
    #xkar-admin-sidebar .xkar-module-menu > .xkar-nav-child { margin-inline-start: 1rem; }
    .xkar-icon-rail #xkar-admin-sidebar .xkar-module-menu > summary { justify-content: center; padding-inline: 0; }
    .xkar-icon-rail #xkar-admin-sidebar .xkar-module-menu > summary > span,
    .xkar-icon-rail #xkar-admin-sidebar .xkar-module-menu > summary::after { display: none; }
    .xkar-icon-rail #xkar-admin-sidebar .xkar-module-menu > .xkar-nav-child { margin-inline-start: 0; }
    #xkar-admin-sidebar [data-sidebar-item="navigation"],
    #xkar-admin-sidebar :is([data-sidebar-item="navigation"], [data-sidebar-item="appearance"]) + :is([data-sidebar-item="users"], [data-sidebar-item="settings"]) {
        margin-block-start: .5rem;
    }
    /* Compact menu link fields */
    .workspace .xkar-navigation-editor tr[data-menu-row] > td:has(> [data-menu-label-mode]) {
        white-space: nowrap;
    }
    .workspace .xkar-navigation-editor tr[data-menu-row] [data-menu-label-mode] {
        width: auto;
        margin-inline-end: .35rem;
        vertical-align: middle;
    }
    .workspace .xkar-navigation-editor tr[data-menu-row] [data-menu-auto-label]:not([hidden]),
    .workspace .xkar-navigation-editor tr[data-menu-row] input[aria-label="Link label"]:not([hidden]) {
        display: inline-block;
        margin: 0;
        vertical-align: middle;
    }
    .workspace .xkar-navigation-editor tr[data-menu-row] input[aria-label="Link label"]:not([hidden]) {
        box-sizing: border-box;
        width: 8rem;
    }
    .workspace .xkar-navigation-table .xkar-menu-destination > input[aria-label="Manual URL"] {
        width: 21%;
        min-width: 5rem;
        flex-shrink: 1;
    }
</style>
<style>
    .workspace .xkar-menu-destination > select.xkar-route-select-replaced { display: none; }
    .xkar-route-picker:not([hidden]) { display: inline-flex; align-items: center; gap: .4rem; min-width: 0; }
    .xkar-route-picker > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .xkar-route-picker button { flex: none; display: inline-grid; place-items: center; min-block-size: 2.75rem; min-inline-size: 2.75rem; }
    .xkar-route-lookup { width: min(42rem, calc(100% - 2rem)); box-sizing: border-box; border: 1px solid var(--admin-border, #d8e1ed); border-radius: .8rem; background: var(--admin-surface, Canvas); color: var(--admin-ink, CanvasText); }
    .xkar-route-lookup::backdrop { background: rgb(15 23 42 / 55%); }
    .xkar-route-lookup header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
    .xkar-route-lookup input { box-sizing: border-box; display: block; width: 100%; margin-block: .25rem .75rem; }
    .xkar-route-results { display: grid; gap: .35rem; max-height: min(22rem, 50dvh); overflow-y: auto; overscroll-behavior: contain; }
    .xkar-route-results button { width: 100%; text-align: start; overflow-wrap: anywhere; color: inherit; background: transparent; border-color: var(--admin-border, #d8e1ed); }
    .xkar-route-results button:is(:hover, [aria-pressed="true"]) { color: var(--pages-accent, LinkText); background: var(--pages-active, Canvas); }
</style>
<style>
    /* Aligned route lookup and manual URL */
    .workspace .xkar-navigation-table .xkar-menu-destination > input[aria-label="Manual URL"]:not([hidden]),
    .workspace .xkar-navigation-table .xkar-menu-destination > .xkar-route-picker:not([hidden]) {
        box-sizing: border-box;
        flex: 1 1 52%;
        width: 52%;
        min-width: 0;
    }
    .workspace .xkar-menu-destination > .xkar-route-picker:not([hidden]) > span {
        flex: 1 1 auto;
        min-width: 0;
    }
    .workspace .xkar-menu-destination > .xkar-route-picker > button {
        margin-inline-start: auto;
    }
</style>
<style>
    /* Square menu lookup buttons */
    .workspace .xkar-navigation-editor :is(button[data-menu-icon-open], .xkar-route-picker > button) {
        display: inline-grid;
        place-items: center;
        flex: 0 0 44px;
        box-sizing: border-box;
        width: 44px;
        height: 44px;
        min-width: 44px;
        min-height: 44px;
        padding: 0;
    }
</style>

<style>
    .workspace .xkar-navigation-editor :is(.xkar-mobile-link-name, .xkar-mobile-link-pencil) { display: none; }
    @media (min-width: 681px) {
        .workspace .xkar-navigation-editor [data-menu-modal-ready] > td:first-child:has(> [data-xkar-menu-grip]) {
            position: relative;
        }
        .workspace .xkar-navigation-editor [data-menu-modal-ready] > td:first-child > [data-xkar-menu-grip] {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
        }
        .workspace .xkar-navigation-editor [data-menu-modal-ready] > td:first-child > .xkar-menu-destination {
            padding-inline-start: 3rem;
        }
    }
    @media (max-width: 680px) {
        .workspace .xkar-navigation-editor .xkar-navigation-table:has([data-menu-modal-ready]) {
            display: block; width: 100%; min-inline-size: 0;
        }
        .workspace .xkar-navigation-editor .xkar-navigation-table:has([data-menu-modal-ready]) thead {
            position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%);
        }
        .workspace .xkar-navigation-editor .xkar-navigation-table:has([data-menu-modal-ready]) tbody { display: block; }
        .workspace .xkar-navigation-editor tr[data-menu-modal-ready] {
            display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center;
            border-block-end: 1px solid var(--admin-border, #d8e1ed);
        }
        .workspace .xkar-navigation-editor tr[data-menu-modal-ready] > td { display: none; }
        .workspace .xkar-navigation-editor tr[data-menu-modal-ready] > td:first-child {
            display: grid; grid-template-columns: auto minmax(0, 1fr);
            align-items: center; gap: .35rem; width: auto; min-width: 0;
            padding: .45rem .25rem .45rem calc(.45rem + var(--xkar-menu-depth, 0) * .45rem);
        }
        .workspace .xkar-navigation-editor tr[data-menu-modal-ready] > td:has(input[type="checkbox"][name$="[active]"]) {
            display: grid; place-items: center; grid-column: 2; grid-row: 1;
            margin-inline-end: 3.25rem; padding: .4rem; min-block-size: 44px;
        }
        .workspace .xkar-navigation-editor tr[data-menu-modal-ready] { position: relative; }
        .workspace .xkar-navigation-editor tr[data-menu-modal-ready] > td:first-child > .xkar-menu-destination { display: none; }
        .workspace .xkar-navigation-editor .xkar-mobile-link-name {
            display: block; width: 100%; min-width: 0; min-height: 44px; text-align: start;
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
            border-color: transparent; background: transparent; color: inherit;
        }
        .workspace .xkar-navigation-editor .xkar-mobile-link-pencil {
            display: grid; place-items: center; width: 44px; height: 44px;
            position: absolute; inset-inline-end: .4rem; top: 50%; transform: translateY(-50%);
        }
        .workspace .xkar-navigation-editor [data-menu-modal-ready] > td:first-child > [data-xkar-menu-grip] { margin: 0; }
    }
    .workspace .xkar-mobile-link-dialog {
        width: min(34rem, calc(100% - 1rem)); max-height: calc(100dvh - 1rem); box-sizing: border-box;
        padding: 1rem; border: 1px solid var(--admin-border, #d8e1ed); border-radius: .8rem;
        background: var(--admin-surface, Canvas); color: var(--admin-ink, CanvasText);
    }
    .workspace .xkar-mobile-link-dialog[open] { display: grid; grid-template-rows: auto minmax(0, 1fr) auto; gap: .65rem; overflow: hidden; }
    .xkar-mobile-link-dialog::backdrop { background: rgb(15 23 42 / 55%); }
    .xkar-mobile-link-dialog h2 { margin: 0; }
    .xkar-mobile-link-fields { overflow-y: auto; overscroll-behavior: contain; padding: .2rem; }
    .xkar-mobile-link-fields [hidden] { display: none !important; }
    .xkar-mobile-link-fields > div + div { margin-block-start: .8rem; }
    .xkar-mobile-field-label { font-size: .88rem; font-weight: 650; margin-block-end: .3rem; }
    .workspace .xkar-mobile-link-fields .xkar-menu-destination { flex-wrap: wrap; }
    .workspace .xkar-mobile-link-fields .xkar-menu-depth-guide { display: none; }
    .workspace .xkar-mobile-link-fields :is(input[aria-label="Manual URL"], input[aria-label="Link label"]):not([hidden]) { width: 100%; box-sizing: border-box; }
    .xkar-mobile-link-dialog footer { display: flex; justify-content: flex-end; gap: .5rem; }
</style>
    <script src="{{ asset('xkar-admin-nav-icons.js') }}?v=1" defer></script>
{{-- pages-settings-homepage --}}
    <link rel="stylesheet" href="{{ asset('xkar-rich-editor.css') }}?v=1">
    <script src="{{ asset('xkar-rich-editor.js') }}?v=2" defer></script>
    <link rel="stylesheet" href="{{ asset('xkar-editor-layout.css') }}?v=9">
    <script src="{{ asset('xkar-editor-layout.js') }}?v=9" defer></script>
    @if ($errors->any())
        <script type="application/json" id="xkar-editor-field-errors">@json($errors->keys())</script>
    @endif
    <link rel="stylesheet" href="{{ asset('xkar-story-images.css') }}?v=1">
    <script src="{{ asset('xkar-story-images.js') }}?v=1" defer></script>
<link rel="stylesheet" href="{{ asset('xkar-users-table.css') }}">
<link rel="stylesheet" href="{{ asset('xkar-profile-password.css') }}">
    <link rel="stylesheet" href="/xkar-admin-compact-dashboard.css">
    <link rel="stylesheet" href="{{ asset('xkar-account-profile-modal.css') }}">
</head>
<body>
<div class="workspace" data-xkar-panel-shell data-xkar-admin-workspace>
    <aside id="xkar-admin-sidebar">
        <a class="brand" href="{{ route('xkar.admin.dashboard') }}"><img src="/xkar-logo-light.svg" alt="XKAR admin dashboard" width="122" height="35"></a>
        <nav aria-label="Administration">
            @php
                $icons = [
                    'dashboard' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
                    'content' => 'M4 5h16v14H4z M8 9h8 M8 13h8',
                    'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-4',
                    'navigation' => 'M5 6h14M5 12h14M5 18h14',
                    'appearance' => 'M12 3a9 9 0 1 0 9 9 7 7 0 0 1-9-9Z',
                    'settings' => 'M4 6h16 M4 12h16 M4 18h16 M8 4v4 M15 10v4 M10 16v4',
                ];
            @endphp
            @foreach ([
                'dashboard' => 'Dashboard',
                'content' => 'Content',
                'my-work' => 'My Work',
                'media' => 'Media Library',
                'navigation' => 'Navigation',
                'appearance' => 'Appearance',
                'users' => 'Users',
                'settings' => 'Settings',
            ] as $path => $label)
                @php
                    $userId = auth()->id();
                    $visible = match ($path) {
                        'content' => \App\Support\XkarAccess::landing($userId) !== null,
                        'my-work', 'media', 'navigation' => true,
                        default => \App\Support\XkarAccess::canSee($userId, $path),
                    };
                @endphp
                @if ($path === 'navigation' && \App\Support\XkarAccess::canSee($userId, 'settings'))
                    @php
                        $enabledModules = \App\Support\XkarModules::enabled();
                    @endphp
                    @if ($enabledModules)
                        <span class="xkar-sidebar-modules-label">Modules</span>
                        @foreach ($enabledModules as $module => $moduleLabel)
                            @if ($module === 'education')
                                <details class="xkar-module-menu" @if (request()->routeIs('xkar.education.*')) open @endif>
                                    <summary title="Education" aria-label="Education">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 10l10-5 10 5-10 5-10-5z M6 12v5c3 3 9 3 12 0v-5 M22 10v6"/>
                                        </svg>
                                        <span>Education</span>
                                    </summary>
                                    <a class="xkar-nav-child" href="{{ route('xkar.education.inbox') }}"
                                        @if (request()->routeIs('xkar.education.inbox', 'xkar.education.settings')) aria-current="page" @endif>Admissions</a>
                                    @foreach (\App\Support\XkarEducation::SECTIONS as $section => $educationLabel)
                                        <a class="xkar-nav-child" href="{{ route('xkar.education.catalog', $section) }}"
                                            @if (request()->routeIs('xkar.education.catalog') && request()->route('section') === $section) aria-current="page" @endif>{{ $educationLabel }}</a>
                                    @endforeach
                                    <a class="xkar-nav-child" href="{{ route('xkar.education.enrollment') }}"
                                        @if (request()->routeIs('xkar.education.enrollment')) aria-current="page" @endif>Enrollment</a>
                                </details>
                            @else
                                <details class="xkar-module-menu" @if (request()->routeIs('xkar.store.*')) open @endif>
                                    <summary title="Store" aria-label="Store">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M4 9h16v12H4z M8 9V7a4 4 0 0 1 8 0v2"/>
                                        </svg>
                                        <span>{{ $moduleLabel }}</span>
                                    </summary>
                                    @foreach (config('xkar-store-navigation') as $storeSection => $storeTabs)
                                        @php
                                            $storeRoutes = array_map(fn ($tab) => 'xkar.store.'.$tab, array_keys($storeTabs));
                                            if ($storeSection === 'Sales') {
                                                $storeRoutes[] = 'xkar.store.order';
                                            }
                                        @endphp
                                        <a class="xkar-nav-child" href="{{ route($storeRoutes[0]) }}"
                                            @if (request()->routeIs(...$storeRoutes)) aria-current="page" @endif>{{ $storeSection }}</a>
                                    @endforeach
                                </details>
                            @endif
                        @endforeach
                    @endif
                @endif
                @continue(!$visible)
                @php
                    $href = match ($path) {
                        'content' => route('xkar.content.index'),
                        'my-work' => route('xkar.live.inbox'),
                        'media' => route('xkar.publishing.media'),
                        'navigation' => route('xkar.publishing.menu'),
                        default => url('admin/'.$path),
                    };
                    $active = match ($path) {
                        'content' => request()->routeIs('xkar.content.index', 'xkar.workflow.queue', 'xkar.workflow.trash', 'xkar.publishing.history', 'xkar.publishing.compare', 'xkar.editorial.checks')
                            || request()->is('admin/pages', 'admin/pages/*', 'admin/stories', 'admin/stories/*', 'admin/portfolio', 'admin/portfolio/*'),
                        'my-work' => request()->routeIs('xkar.live.*'),
                        'media' => request()->routeIs('xkar.publishing.media'),
                        'navigation' => request()->routeIs('xkar.publishing.menu'),
                        default => request()->is('admin/'.$path, 'admin/'.$path.'/*')
                            || ($path === 'settings' && request()->routeIs('xkar.publishing.website', 'xkar.workflow.redirects')),
                    };
                @endphp
                <a href="{{ $href }}" @if ($active) aria-current="page" @endif data-sidebar-item="{{ $path }}">
                    @if (isset($icons[$path]))
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px;margin-inline-end:8px"><path d="{{ $icons[$path] }}"/></svg>
                    @endif
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </aside>
    <div class="panel">
        <header>
            <div class="xkar-header-start">
                <button class="xkar-header-control xkar-sidebar-toggle" type="button" aria-controls="xkar-admin-sidebar" aria-expanded="true" aria-label="Hide sidebar" hidden>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M5 6h14M5 12h14M5 18h14"/></svg>
                </button>
                <a class="xkar-header-home" href="{{ route('xkar.admin.dashboard') }}" aria-label="Admin home" title="Admin home">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7v10H3z M9 20v-7h6v7"/></svg>
                </a>
                <nav class="xkar-breadcrumbs" aria-label="Breadcrumb">
                    <span data-pages-admin-label>Admin</span>
                    <span aria-hidden="true">/</span>
                    <strong aria-current="page">@yield('title', 'Administration')</strong>
                </nav>
            </div>
            <details class="account">
                <summary>{{ auth()->user()->name }}</summary>
                <div>
                    @if (\Illuminate\Support\Facades\Route::has('xkar.admin.profile.edit'))
                        <a href="{{ route('xkar.admin.profile.edit') }}">Profile settings</a>
                    @endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Sign out</button>
                    </form>
                </div>
            </details>
        </header>
        <div class="xkar-admin-loader" data-xkar-admin-loader role="status" hidden>
            <span class="xkar-admin-spinner" aria-hidden="true"></span>
            Loading content
        </div>
        <main id="main" tabindex="-1">@yield('content')</main>
    </div>
</div>
    @include('xkar-cms.admin-login-modal')
<datalist id="xkar-menu-icon-options" data-keywords="{{ json_encode(\App\Support\XkarMenuIcons::KEYWORDS) }}">
    <option value="auto">Match the link name or destination</option>
    @foreach (\App\Support\XkarMenuIcons::PATHS as $name => $path)
        <option value="{{ $name }}" data-path="{{ $path }}"></option>
    @endforeach
</datalist>
<dialog id="xkar-menu-icon-dialog" aria-labelledby="xkar-menu-icon-title">
    <div class="xkar-icon-dialog-header">
        <h2 id="xkar-menu-icon-title">Icon lookup</h2>
        <form method="dialog"><button type="submit">Close</button></form>
    </div>
    <label for="xkar-menu-icon-search">Search icons</label>
    <input id="xkar-menu-icon-search" type="search" autofocus autocomplete="off">
    <div class="xkar-icon-results">
        <div class="xkar-icon-gallery">
            <button type="button" data-menu-icon-choice="auto">Auto</button>
            @foreach (\App\Support\XkarMenuIcons::PATHS as $name => $path)
                <button type="button" data-menu-icon-choice="{{ $name }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="{{ $path }}"></path>
                    </svg>
                    <span>{{ ucfirst(str_replace('-', ' ', $name)) }}</span>
                </button>
            @endforeach
        </div>
        <p data-menu-icon-empty role="status" hidden>No icons match your search.</p>
    </div>
</dialog>
<script defer src="{{ asset('xkar-users-table.js') }}?v=2"></script>
<script defer src="{{ asset('xkar-account-profile-modal.js') }}?v=4"></script>
<script defer src="{{ asset('xkar-profile-password.js') }}?v=2"></script>
    @if (\Illuminate\Support\Facades\Route::has('xkar.admin.profile.edit'))
        @include('xkar-cms.account-profile-modal')
    @endif
</body>
</html>
