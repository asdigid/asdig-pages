@if (empty($link['children']))
    @include('xkar-cms.menu-layout-link')
@else
    @php
        $submenuId = 'xkar-submenu-'.$device.'-'.\Illuminate\Support\Str::uuid();
    @endphp
    <div class="xkar-menu-branch">
        @include('xkar-cms.menu-layout-link')
        <button type="button" popovertarget="{{ $submenuId }}" aria-label="Open {{ $link['label'] }} submenu">⌄</button>
        <div id="{{ $submenuId }}" popover class="xkar-menu-children" aria-label="{{ $link['label'] }} submenu">
            @foreach ($link['children'] as $childLink)
                @include('xkar-cms.menu-layout-item', ['link' => $childLink])
            @endforeach
        </div>
    </div>
@endif
