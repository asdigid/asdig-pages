@php
    $menuPath = ltrim($link['path'], '/');
    $menuCurrent = $menuPath === '#home' ? request()->is('/') :
        (str_starts_with($link['path'], '/') && !str_contains($menuPath, '?') && request()->is($menuPath));
@endphp
<a href="{{ $link['href'] }}" @if ($menuCurrent) aria-current="page" @endif>
@if (($device ?? null) === 'mobile' && ($type ?? null) === 'bottom')
    @php
        $icon = \App\Support\XkarMenuIcons::resolve($link['icon'] ?? 'auto', $link['label'], $link['icon_destination'] ?? $link['path']);
        $iconPath = \App\Support\XkarMenuIcons::PATHS[$icon];
    @endphp
    <svg class="xkar-mobile-menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="{{ $iconPath }}"></path>
    </svg>
@endif
<span class="xkar-layout-menu-label">{{ $link['label'] }}</span></a>
