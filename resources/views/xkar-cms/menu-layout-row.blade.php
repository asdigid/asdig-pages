<tr data-menu-row>
    <td>
    <div class="xkar-menu-destination">
    <span class="xkar-menu-depth-guide" aria-hidden="true">↳</span>
    <button type="button" data-xkar-menu-grip aria-label="Reorder link. Use Up or Down to reorder, Left or Right to change nesting." title="Drag to reorder">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3v18M3 12h18M9 6l3-3 3 3M9 18l3 3 3-3M6 9l-3 3 3 3M18 9l3 3-3 3"/>
        </svg>
    </button>
    <input type="hidden" data-xkar-menu-depth name="menu_lists[{{ $type }}][{{ $index }}][depth]" value="{{ $row['depth'] ?? 0 }}">
    <select aria-label="Link source" data-menu-source-mode>
        <option value="system">System</option>
        <option value="manual" @selected(($row['source'] ?? 'manual') === 'manual')>Manual</option>
    </select>
    <select aria-label="Link destination" name="menu_lists[{{ $type }}][{{ $index }}][source]">
        <option value="manual" hidden>Manual link</option>
        @foreach ($menuDestinations as $id => $destination)
            <option value="{{ $id }}" data-icon-label="{{ $destination['label'] }}" data-icon-destination="{{ $destination['path'] }}" @selected(($row['source'] ?? '') === $id)>{{ $destination['label'] }} · {{ $destination['path'] }}</option>
        @endforeach
    </select>
    <input aria-label="Manual URL" name="menu_lists[{{ $type }}][{{ $index }}][url]" maxlength="500"
        value="{{ $row['url'] ?? '' }}" placeholder="/page or https://example.com">
    </div>
    </td>
    <td>
        <select aria-label="Label mode" data-menu-label-mode>
            <option value="auto">Auto</option>
            <option value="manual" @selected(filled($row['label'] ?? '') || ($row['source'] ?? 'manual') === 'manual')>Manual</option>
        </select>
        <span data-menu-auto-label hidden></span>
        <input aria-label="Link label" name="menu_lists[{{ $type }}][{{ $index }}][label]" maxlength="160"
        value="{{ $row['label'] ?? '' }}" placeholder="Label">
    </td>
    <td>
    @if ($type !== 'sidebar')
        <select aria-label="Pin link" name="menu_lists[{{ $type }}][{{ $index }}][pin]">
            @foreach (['none' => 'Unpinned', 'left' => 'Pin to left', 'right' => 'Pin to right'] as $value => $label)
                <option value="{{ $value }}" @selected(($row['pin'] ?? 'none') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    @else
        <input type="hidden" name="menu_lists[{{ $type }}][{{ $index }}][pin]" value="none">
    @endif
    </td>
    <td>
        <div class="xkar-menu-icon-picker">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path></path>
            </svg>
            <input aria-label="Link icon" data-menu-icon list="xkar-menu-icon-options"
                name="menu_lists[{{ $type }}][{{ $index }}][icon]" maxlength="32"
                placeholder="Auto" value="{{ $row['icon'] ?? 'auto' }}">
            <button type="button" data-menu-icon-open aria-haspopup="dialog"
                aria-label="Look up icon" title="Look up icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="{{ \App\Support\XkarMenuIcons::PATHS['search'] }}"></path>
                </svg>
            </button>
        </div>
    </td>
    <td>
        <input type="hidden" name="menu_lists[{{ $type }}][{{ $index }}][active]" value="0">
        <input type="checkbox" aria-label="Active menu link" name="menu_lists[{{ $type }}][{{ $index }}][active]"
            value="1" @checked($row['active'] ?? true)>
    </td>
    <td><button type="button" data-menu-remove aria-label="Remove link" title="Remove link"
        style="display: inline-grid; place-items: center; min-width: 44px; min-height: 44px">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5m4-5v5"/>
        </svg>
    </button></td>
</tr>
