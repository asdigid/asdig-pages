@php
    $publicMenu = \App\Support\XkarPublicMenu::settings();
    $publicItems = \App\Support\XkarPublicMenu::items($publicMenu, \App\Support\XkarPublicMenu::options(true));
    $publicHome = request()->routeIs('home', 'xkar.layout.frame');
@endphp
<button type="button" class="xkar-public-menu-toggle" aria-controls="xkar-public-menu" aria-expanded="false" hidden>
    <span aria-hidden="true">☰</span> Menu
</button>
<nav id="xkar-public-menu" aria-label="{{ $publicMenu['name'] ?? 'Main navigation' }}">
    @foreach ($publicItems as $item)
        @if ($item['enabled'])
            @php
                $path = $item['path'];
                $anchor = str_starts_with($path, '#');
                $href = $anchor ? ($publicHome ? $path : url('/').$path) : url($path);
            @endphp
            <a href="{{ $href }}" @if (($publicHome && $path === '#home') || (!$anchor && request()->is(ltrim($path, '/')))) aria-current="page" @endif>{{ $item['label'] }}</a>
        @endif
    @endforeach
    <a class="xkar-legacy-account" href="{{ \App\Support\XkarUserDashboard::accountUrl() }}">Account</a>
</nav>
