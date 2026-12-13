@php
    $menuLayouts = \App\Support\XkarMenuLayouts::TYPES;
    $menuDestinations = \App\Support\XkarMenuLayouts::destinations($items);
@endphp
<fieldset>
    <legend>Menu types</legend>
    @foreach (['desktop' => 'Desktop menu type', 'mobile' => 'Mobile menu type'] as $device => $label)
        <label for="menu-type-{{ $device }}">{{ $label }}</label>
        <select id="menu-type-{{ $device }}" name="menu_types[{{ $device }}]">
            <option value="current" @selected(old("menu_types.$device", $settings['menu_types'][$device] ?? 'current') === 'current')>Use current menu</option>
            @foreach ($menuLayouts as $type => $title)
                <option value="{{ $type }}" @selected(old("menu_types.$device", $settings['menu_types'][$device] ?? 'current') === $type)>{{ $title }}</option>
            @endforeach
        </select>
    @endforeach
</fieldset>
@foreach ($menuLayouts as $type => $title)
    @php
        $menuRows = old() ? old("menu_lists.$type", []) :
            ($settings['menu_lists'][$type] ?? \App\Support\XkarMenuLayouts::defaults($type, $items));
    @endphp
    <fieldset data-menu-list="{{ $type }}">
        <legend>{{ $title }} links</legend>
        <div data-menu-rows>
            @foreach ($menuRows as $index => $row)
                @include('xkar-cms.menu-layout-row')
            @endforeach
        </div>
        <template>
            @include('xkar-cms.menu-layout-row', ['index' => '__ROW__', 'row' => []])
        </template>
        <button type="button" data-menu-add>Add link</button>
    </fieldset>
@endforeach
