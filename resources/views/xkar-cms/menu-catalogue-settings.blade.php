@php
    $menuLayouts = \App\Support\XkarMenuLayouts::TYPES;
@endphp
<form method="post" action="{{ $base }}?tab=settings" class="contact-form">
    @csrf
    <input type="hidden" name="catalogue_action" value="settings">
<fieldset>
    <legend>Menu types</legend>
    @foreach (['desktop' => 'Desktop menu type', 'mobile' => 'Mobile menu type'] as $device => $label)
        <label for="menu-type-{{ $device }}">{{ $label }}</label>
        <select id="menu-type-{{ $device }}" name="menu_types[{{ $device }}]">
            @foreach ($menuLayouts as $type => $title)
                <option value="{{ $type }}" @selected(old("menu_types.$device", \App\Support\XkarMenuLayouts::assignedType($settings, $device)) === $type)>{{ $title }}</option>
            @endforeach
        </select>
    @endforeach
</fieldset>
<fieldset>
        <legend>Mobile navigation</legend>
        <input type="hidden" name="mobile_scroll" value="0">
        <label>
            <input type="checkbox" name="mobile_scroll" value="1" @checked(old('mobile_scroll', $settings['mobile_scroll'] ?? true))>
            Scroll mobile navigation
        </label>
        <label for="mobile-nav-limit">Mobile links per row</label>
        <input id="mobile-nav-limit" name="mobile_nav_limit" type="number" min="3" max="8" required
            value="{{ old('mobile_nav_limit', $settings['mobile_nav_limit'] ?? 5) }}">
        <p>Includes pinned links. Extra links scroll sideways when scrolling is on and wrap to the next row when it is off.</p>
    </fieldset>
    <button class="button" type="submit">Save menu settings</button>
</form>
