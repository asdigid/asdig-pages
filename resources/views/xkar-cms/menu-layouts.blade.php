@php
    $mobileMenuSettings = $mobileMenuSettings ?? \App\Support\XkarPublicMenu::settings();
    $configuredItems = \App\Support\XkarPublicMenu::items($mobileMenuSettings, \App\Support\XkarPublicMenu::options(true));
@endphp
@foreach (['desktop', 'mobile'] as $device)
    @php
        $assignment = \App\Support\XkarMenuLayouts::assignedMenu($mobileMenuSettings, $device);
        $type = $assignment['type'];
        $menuId = $assignment['id'];
    @endphp
    @if ($type === 'off' && !($headerMenu ?? false))
        <div hidden data-xkar-menu-device="{{ $device }}" style="display:none!important"></div>
    @endif
    @if (isset(\App\Support\XkarMenuLayouts::TYPES[$type]) && (($type === 'top') === ($headerMenu ?? false)))
        @php
            $rows = $mobileMenuSettings['menu_lists'][$menuId] ?? (isset(\App\Support\XkarMenuLayouts::TYPES[$menuId]) ? \App\Support\XkarMenuLayouts::defaults($menuId, $configuredItems) : []);
            $layoutLinks = \App\Support\XkarMenuLayouts::tree($rows, $configuredItems);
            $label = \App\Support\XkarMenuLayouts::catalogue($mobileMenuSettings)[$menuId]['title'] ?? 'Navigation';
            $scroll = $type === 'bottom' && ($device === 'desktop' || ($mobileMenuSettings['mobile_scroll'] ?? true));
        @endphp
        <div class="xkar-layout-menu xkar-layout-menu--{{ $type }}" data-xkar-menu-device="{{ $device }}" @if ($device === 'mobile' && $type === 'bottom') data-xkar-bottom-style="{{ $mobileMenuSettings['menu_catalogue'][$menuId]['bottom_bar_style'] ?? 'above' }}" @endif>
            @if ($type === 'sidebar')
                <details>
                    <summary>Menu</summary>
                    <nav aria-label="{{ $label }}">
                        @foreach ($layoutLinks as $link)
                            @include('xkar-cms.menu-layout-item')
                        @endforeach
                    </nav>
                </details>
            @else
                <nav aria-label="{{ $label }}" @if ($device === 'mobile' && $type === 'bottom')
                    style="--xkar-nav-limit: {{ max(3, min(8, (int) ($mobileMenuSettings['mobile_nav_limit'] ?? 5))) }}"
                    @endif class="xkar-layout-menu-bar{{ $scroll ? ' xkar-layout-menu-bar--scroll' : '' }}">
                    @foreach (['left', 'none', 'right'] as $pin)
                        <div class="xkar-layout-menu-group xkar-layout-menu-group--{{ $pin }}">
                            @foreach ($layoutLinks as $link)
                                @if ($link['pin'] === $pin)
                                    @include('xkar-cms.menu-layout-item')
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </nav>
            @endif
        </div>
    @endif
@endforeach
