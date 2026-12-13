<form method="post" action="{{ $base }}?edit=current">
    @csrf
<div class="contact-form">
        <label for="menu_name">Menu name</label>
        <input id="menu_name" name="menu_name" maxlength="80" required value="{{ old('menu_name', $settings['name'] ?? 'Main navigation') }}">
    </div>
<div class="cms-table-scroll" style="overflow-x:auto;margin-block:1rem">
        <button type="button" data-xkar-menu-weights aria-expanded="false">Show row weights</button>
        <table data-xkar-menu-table class="cms-table" style="width:100%;text-align:start">
            <thead><tr><th scope="col">Destination</th><th scope="col">Link label</th><th scope="col" data-xkar-menu-weight hidden>Position</th><th scope="col">Show</th></tr></thead>
            <tbody>
            @foreach ($items as $id => $item)
                <tr data-xkar-menu-row>
                    <td><button type="button" data-xkar-menu-grip aria-label="Reorder link. Use Up or Down arrow keys." title="Drag to reorder">↕</button><code>{{ $item['path'] }}</code></td>
                    <td><input aria-label="Link label for {{ $item['path'] }}" name="items[{{ $id }}][label]" maxlength="160" required value="{{ old("items.$id.label", $item['label']) }}"></td>
                    <td data-xkar-menu-weight hidden><input aria-label="Position for {{ $item['path'] }}" name="items[{{ $id }}][position]" type="number" min="0" max="10000" required value="{{ old("items.$id.position", $item['position']) }}" style="width:6rem"></td>
                    <td>
                        <input type="hidden" name="items[{{ $id }}][enabled]" value="0">
                        <input type="checkbox" aria-label="Show {{ $item['path'] }}" name="items[{{ $id }}][enabled]" value="1" @checked(old("items.$id.enabled", $item['enabled']))>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <button class="button" type="submit">Save menu</button>
    <p data-xkar-menu-order-status role="status"></p>
</form>
