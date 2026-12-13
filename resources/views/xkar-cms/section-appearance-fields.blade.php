@if ($kind === 'pages')
    @php
        $sectionAppearance = json_decode($entry->section_appearance ?? '{}', true) ?? [];
        $sectionImages = \App\Support\XkarMediaUsage::library()->orWhere('id', old('section_appearance.image', $sectionAppearance['image'] ?? 0))->orderBy('name')->get(['id', 'name']);
    @endphp
    <fieldset>
        <legend>Section appearance</legend>
        <label for="child-layout">Child page layout</label>
        <select id="child-layout" name="section_appearance[child_layout]">
            @foreach (['' => 'Use default', 'cards' => 'Cards', 'carousel' => 'Carousel', 'slider' => 'Slider'] as $value => $label)
                <option value="{{ $value }}" @selected(old('section_appearance.child_layout', $sectionAppearance['child_layout'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="child-autoplay">Slider autoplay</label>
        <select id="child-autoplay" name="section_appearance[child_autoplay]">
            @foreach (['default' => 'Use default', 'on' => 'On', 'off' => 'Off'] as $value => $label)
                <option value="{{ $value }}" @selected(old('section_appearance.child_autoplay', $sectionAppearance['child_autoplay'] ?? 'default') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="section-width">Container width</label>
        <select id="section-width" name="section_appearance[width]">
            @foreach (['' => 'Use theme default', 'contained' => 'Contained', 'full-background' => 'Full width', 'full-content' => 'Full width (legacy full content)'] as $value => $label)
                <option value="{{ $value }}" @selected(old('section_appearance.width', $sectionAppearance['width'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="section-content-width">Content width</label>
        <select id="section-content-width" name="section_appearance[content_width]">
            @foreach (['' => 'Use default', 'fixed' => 'Fixed width', 'fluid' => 'Fill container'] as $value => $label)
                <option value="{{ $value }}" @selected(old('section_appearance.content_width', $sectionAppearance['content_width'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="section-color">Background color</label>
        <input id="section-color" name="section_appearance[color]" type="text" maxlength="7" placeholder="#EEF2FF" value="{{ old('section_appearance.color', $sectionAppearance['color'] ?? '') }}">
        <small>Enter a six-digit hex color or leave blank to use the theme color.</small>
        <label for="section-image">Background image</label>
        <select id="section-image" name="section_appearance[image]">
            <option value="">No background image</option>
            @foreach ($sectionImages as $image)
                <option value="{{ $image->id }}" @selected((string) old('section_appearance.image', $sectionAppearance['image'] ?? '') === (string) $image->id)>{{ $image->name }}</option>
            @endforeach
        </select>
        <label for="section-overlay">Background image overlay (%)</label>
        <input id="section-overlay" name="section_appearance[overlay]" type="number" min="0" max="90" value="{{ old('section_appearance.overlay', $sectionAppearance['overlay'] ?? 35) }}">
        <label for="section-height-mode">Section height</label>
        <select id="section-height-mode" name="section_appearance[height_mode]">
            <option value="">Fit to content</option>
            <option value="fixed" @selected(old('section_appearance.height_mode', $sectionAppearance['height_mode'] ?? '') === 'fixed')>Fixed height with scrolling</option>
        </select>
        <label for="section-height">Fixed height (px)</label>
        <input id="section-height" name="section_appearance[height]" type="number" min="180" max="1600" value="{{ old('section_appearance.height', $sectionAppearance['height'] ?? 480) }}">
        <label><input type="checkbox" name="section_appearance_reset" value="1" @checked(old('section_appearance_reset'))> Reset section appearance to theme defaults</label>
    </fieldset>
@endif
