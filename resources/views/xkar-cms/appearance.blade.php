@extends('xkar-cms.workspace')
@section('title', 'Appearance')
@push('xkar-cms-head')
    <link data-xkar-page-style rel="stylesheet" href="/xkar-website-theme.css?v=20261126-2">
    <link data-xkar-page-style rel="stylesheet" href="/xkar-theme-gallery.css?v=20261127-preview-footer">
@endpush
@section('content')
<h1>Appearance</h1>
@include('xkar-cms.page-description', ['description' => 'Customize the public website and admin workspace.'])
<div class="xkar-appearance-tabs" role="tablist" aria-label="Appearance">
    <button type="button" id="xkar-website-tab" role="tab" aria-controls="xkar-website-themes" aria-selected="true">Website</button>
    <button type="button" id="xkar-admin-tab" role="tab" aria-controls="xkar-admin-themes" aria-selected="false" tabindex="-1">Admin</button>
</div>

<section id="xkar-website-themes" class="xkar-theme-settings" role="tabpanel" aria-labelledby="xkar-website-tab" data-xkar-theme-gallery>
    <h2>Website theme</h2>
    @include('xkar-cms.page-description', ['description' => 'Choose a theme for the public website.'])
    @include('xkar-cms.web-engineering-theme-card')

    @if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
    @error('theme') <p role="alert">{{ $message }}</p> @enderror
    <p>
        <label for="xkar-theme-filter">Color mode</label>
        <select id="xkar-theme-filter" data-xkar-theme-filter>
            <option value="all">All</option>
            <option value="light">Light</option>
            <option value="dark">Dark</option>
        </select>
    </p>
    @php
        $selectedDesign = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')
            ->where('key', 'website_design')->value('value');
        $designs = config('xkar-website-variants', []);
        $activeTheme = is_string($selectedDesign) && $selectedDesign !== 'current' && isset($designs[$selectedDesign])
            ? null
            : \App\Support\XkarWebsiteThemes::active();
    @endphp
    <div class="xkar-theme-gallery">
        @foreach (\App\Support\XkarWebsiteThemes::THEMES as $key => $theme)
            <article class="xkar-theme-card" data-theme-mode="{{ $theme['mode'] }}">
                <div class="xkar-theme-thumbnail" data-xkar-palette="{{ $key }}" aria-hidden="true">
                    <div class="xkar-theme-thumbnail-bar"><b>XKAR</b><span>Services　 Portfolio　 Stories</span></div>
                    <div class="xkar-theme-thumbnail-hero">
                        <strong>Websites and software<br>for everyday business</strong>
                        <span>Work with XKAR →</span>
                    </div>
                    <div class="xkar-theme-thumbnail-services"><i></i><i></i><i></i></div>
                </div>
                <div class="xkar-theme-card-body">
                    <h3>{{ $theme['name'] }}</h3>
                    <p>{{ ucfirst($theme['mode']) }}@if ($key === $activeTheme) · <strong>Active</strong>@endif</p>
                    <div class="xkar-theme-actions">
                        <a href="{{ route('xkar.admin.appearance.preview', $key) }}" target="_blank" rel="noopener" data-xkar-website-preview="{{ $theme['name'] }}" data-xkar-theme-key="{{ $key }}" data-xkar-theme-current="{{ $key === $activeTheme ? '1' : '0' }}" aria-haspopup="dialog" aria-label="Preview {{ $theme['name'] }}">Preview</a>
                        @if ($key !== $activeTheme)
                            <form method="post" action="{{ route('xkar.admin.appearance.website-theme') }}" data-xkar-theme-apply="{{ $theme['name'] }}">
                                @csrf
                                <button type="submit" name="theme" value="{{ $key }}" aria-label="Apply {{ $theme['name'] }}">Apply</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>
<section id="xkar-admin-themes" class="xkar-theme-settings" role="tabpanel" aria-labelledby="xkar-admin-tab" hidden>
    <h2>Admin theme</h2>
    @include('xkar-cms.page-description', ['description' => 'Choose a theme for the admin workspace.'])
    <p>Applies to the admin workspace in this browser.</p>
    <div class="xkar-theme-gallery">
        @foreach (['system' => 'Follow device', 'light' => 'Light', 'dark' => 'Dark', 'teal-light' => 'Teal Light', 'teal-dark' => 'Teal Dark'] as $choice => $label)
            <article class="xkar-theme-card">
                <div class="xkar-admin-thumbnail" data-xkar-admin-choice="{{ $choice }}" aria-hidden="true">
                    <div><b>XKAR</b><span>Dashboard</span><small>Pages</small><small>Stories</small></div>
                    <div><strong>Dashboard</strong><span></span><span></span></div>
                </div>
                <div class="xkar-theme-card-body">
                    <h3>{{ $label }}</h3>
                    <p data-xkar-admin-active="{{ $choice }}" hidden><strong>Active</strong></p>
                    <button type="button" data-xkar-admin-option="{{ $choice }}" data-xkar-admin-label="{{ $label }}" aria-label="Apply {{ $label }}">Apply</button>
                </div>
            </article>
        @endforeach
    </div>
</section>
<dialog class="xkar-theme-preview" data-xkar-theme-preview aria-labelledby="xkar-theme-preview-title">
    <form id="xkar-palette-preview-close" method="dialog" class="xkar-theme-preview-heading">
        <h2 id="xkar-theme-preview-title">Website theme preview</h2>
        <button autofocus>Close</button>
    </form>
    <iframe title="Homepage preview" sandbox></iframe>
    <footer class="xkar-preview-footer">
        <button type="submit" form="xkar-palette-preview-close">Cancel</button>
    <form method="post" action="{{ route('xkar.admin.appearance.website-theme') }}" data-xkar-theme-apply="" data-xkar-preview-apply hidden>
            @csrf
            <input type="hidden" name="theme">
            <button type="submit" class="button">Apply theme</button>
        </form>
    </footer>
</dialog>
<dialog class="xkar-theme-confirm" data-xkar-theme-confirm aria-labelledby="xkar-theme-confirm-title">
    <form method="dialog">
        <h2 id="xkar-theme-confirm-title">Confirm theme change</h2>
        <p data-xkar-theme-message></p>
        <div class="xkar-theme-actions">
            <button value="cancel" autofocus>Cancel</button>
            <button value="apply">Apply theme</button>
        </div>
    </form>
</dialog>
@endsection
