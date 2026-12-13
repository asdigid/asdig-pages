<form method="post" action="{{ $base }}{{ $edit !== '' ? '?edit='.$edit : '?add_menu=1' }}" class="contact-form">
    @csrf
    <input type="hidden" name="catalogue_action" value="details">
    <input type="hidden" name="menu_edit_type" value="{{ $edit }}">
    <label for="xkar-menu-title">Menu</label>
    <input id="xkar-menu-title" name="title" required maxlength="80" value="{{ old('title', $types[$edit] ?? '') }}">
    <label for="xkar-menu-description">Description</label>
    <textarea id="xkar-menu-description" name="description" maxlength="250" rows="2">{{ old('description', $descriptions[$edit] ?? '') }}</textarea>
    @foreach (['desktop' => 'Desktop Mode', 'mobile' => 'Mobile Mode'] as $device => $field)
        <label for="xkar-menu-{{ $device }}-mode">{{ $field }}</label>
        <select id="xkar-menu-{{ $device }}-mode" name="{{ $device }}_mode">
            @php
                $activeMenu = \App\Support\XkarMenuLayouts::assignedMenu($settings, $device);
                $mode = $edit !== '' && $activeMenu['id'] === $edit ? $activeMenu['type'] : 'off';
            @endphp
            @foreach (['off' => 'Hidden', 'top' => 'Top bar', 'sidebar' => 'Sidebar', 'bottom' => 'Bottom bar'] as $value => $option)
                <option value="{{ $value }}" @selected(old($device.'_mode', $mode) === $value)>{{ $option }}</option>
            @endforeach
        </select>
    @endforeach
    <div class="xkar-bottom-bar-style-field">
        <label for="xkar-bottom-bar-style">Bottom bar style</label>
        <select id="xkar-bottom-bar-style" name="bottom_bar_style">
            @foreach (['above' => 'Icon above label', 'left' => 'Icon left of label', 'right' => 'Icon right of label', 'labels' => 'Labels only', 'icons' => 'Icons only'] as $value => $option)
                <option value="{{ $value }}" @selected(old('bottom_bar_style', $menus[$edit]['bottom_bar_style'] ?? 'above') === $value)>{{ $option }}</option>
            @endforeach
        </select>
    </div>
    <p>Choosing a mode assigns this menu to that device.</p>
    <button type="submit" class="button">{{ $edit === '' ? 'Add menu' : 'Save menu details' }}</button>
</form>
