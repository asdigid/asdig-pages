@extends('xkar-cms.workspace')
@section('title', 'Navigation')
@section('content')
@php
    $base = route('xkar.publishing.menu');
    $tab = request()->query('tab') === 'settings' ? 'settings' : 'menus';
    $menus = \App\Support\XkarMenuLayouts::catalogue($settings);
    $types = ['current' => 'Current menu'] + array_map(static fn ($menu) => $menu['title'], $menus);
    $descriptions = ['current' => 'Website links and desktop or mobile visibility.']
        + array_map(static fn ($menu) => $menu['description'], $menus);
    $edit = request()->query('edit', '');
    $edit = is_string($edit) && isset($types[$edit]) ? $edit : '';
@endphp
<div class="xkar-menu-titlebar" style="display: block">
    <h1>Navigation</h1>
    @include('xkar-cms.page-description', ['description' => 'Configure menus, link visibility, and navigation layouts for desktop and mobile.'])
</div>
<div data-xkar-menu-toolbar style="display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: .5rem; padding-block-end: .65rem; margin-block-end: 1rem; border-block-end: 1px solid var(--admin-border, #d8e1ed)">
<nav style="margin: 0; border: 0; padding: .2rem" aria-label="Menu management" class="xkar-menu-tabs">
    <a href="{{ $base }}" @if ($tab === 'menus') aria-current="page" @endif>Menus</a>
    <a href="{{ $base }}?tab=settings" @if ($tab === 'settings') aria-current="page" @endif>Menu settings</a>
</nav>
    @if ($tab === 'menus' && $edit === '' && !request()->boolean('add_menu'))
        <a class="button" style="display: inline-flex; align-items: center; min-block-size: 2.75rem; box-sizing: border-box; white-space: nowrap; text-decoration: none; border-radius: .55rem" href="{{ $base }}?add_menu=1">Add Menu</a>
    @endif
</div>
@if ($tab === 'settings')
    <h2>Menu settings</h2>
    @include('xkar-cms.page-description', ['description' => 'Configure how navigation appears on desktop and mobile.'])
@elseif ($edit === '' && !request()->boolean('add_menu'))
    <h2>Menus</h2>
    @include('xkar-cms.page-description', ['description' => 'Create menus and edit their links.'])
@endif
<p><a href="{{ route('xkar.layout.preview') }}">Preview and apply layout</a></p>
@if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
@if ($errors->any())
    <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
@if ($tab === 'settings')
    @include('xkar-cms.menu-catalogue-settings')
@elseif (request()->boolean('add_menu') && $edit === '')
    <h2>Add menu</h2>
    @include('xkar-cms.menu-catalogue-details')
@elseif ($edit !== '')
    <p><a href="{{ $base }}">← All menus</a></p>
    <h2>{{ $types[$edit] }}</h2>
    <p>{{ $descriptions[$edit] }}</p>
    @if ($edit === 'current')
        @include('xkar-cms.menu-catalogue-current')
    @else
        @include('xkar-cms.menu-catalogue-details')
        @include('xkar-cms.menu-catalogue-links')
    @endif
@else
    <div class="xkar-menu-catalogue">
        <table class="cms-table" data-xkar-menu-manage>
            <thead><tr><th scope="col">Title</th><th scope="col">Description</th></tr></thead>
            <tbody>
                @foreach ($menus as $id => $menu)
                    <tr>
                        <th scope="row"><a href="{{ $base }}?edit={{ $id }}">{{ $menu['title'] }}</a></th>
                        <td><span title="{{ $descriptions[$id] }}">{{ $descriptions[$id] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <style>
            .workspace table[data-xkar-menu-manage] { inline-size: 100%; table-layout: fixed; }
            .workspace table[data-xkar-menu-manage] :is(th, td) { overflow-wrap: anywhere; }
            .workspace table[data-xkar-menu-manage] th:first-child { inline-size: 39%; }
            .workspace table[data-xkar-menu-manage] tbody tr { position: relative; }
            .workspace table[data-xkar-menu-manage] tbody th a { color: var(--pages-accent, var(--admin-blue, LinkText)); text-decoration: none; }
            .workspace table[data-xkar-menu-manage] tbody th a::after { content: ""; position: absolute; inset: 0; }
            .workspace table[data-xkar-menu-manage] tbody tr:hover,
            .workspace table[data-xkar-menu-manage] tbody tr:focus-within { background: var(--pages-active, var(--admin-active, Canvas)); }
            .workspace table[data-xkar-menu-manage] td span {
                display: -webkit-box;
                -webkit-box-orient: vertical;
                -webkit-line-clamp: 2;
                overflow: hidden;
            }
        </style>
    </div>
@endif
@endsection
