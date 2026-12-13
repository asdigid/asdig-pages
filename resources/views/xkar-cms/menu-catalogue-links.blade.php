@php
    $type = $edit;
    $menuDestinations = \App\Support\XkarMenuLayouts::destinations($items);
    $inputType = isset(\App\Support\XkarMenuLayouts::TYPES[$type]) ? $type : 'top';
    $menuRows = old('catalogue_action') === 'links' ? old("menu_lists.$inputType", []) :
        ($settings['menu_lists'][$type] ?? (isset(\App\Support\XkarMenuLayouts::TYPES[$type]) ? \App\Support\XkarMenuLayouts::defaults($type, $items) : []));
    $menuRows = is_array($menuRows) ? $menuRows : [];
    $adding = request()->boolean('add') && !session()->hasOldInput() && count($menuRows) < 40;
@endphp
<form id="menu-links" method="post" action="{{ $base }}?edit={{ $type }}" class="xkar-navigation-editor">
    @csrf
    <input type="hidden" name="catalogue_action" value="links">
    <input type="hidden" name="menu_edit_type" value="{{ $type }}">
    <fieldset data-menu-list="{{ $type }}">
        <legend>Links</legend>
        <div class="cms-table-scroll">
            <table class="cms-table xkar-navigation-table">
                <thead>
                    <tr><th scope="col">Destination</th><th scope="col">Link label</th><th scope="col">Pin</th><th scope="col">Icon</th><th scope="col">Active</th><th scope="col">Operations</th></tr>
                </thead>
                <tbody data-menu-rows>
            @foreach ($menuRows as $index => $row)
                @include('xkar-cms.menu-layout-row')
            @endforeach
            @if ($adding)
                @include('xkar-cms.menu-layout-row', ['index' => 'added', 'row' => []])
            @endif
                </tbody>
            </table>
        </div>
        <template>
            @include('xkar-cms.menu-layout-row', ['index' => '__ROW__', 'row' => []])
        </template>
        <button type="button" data-menu-add>Add link</button>
    </fieldset>
    <button class="button" type="submit">Save menu</button>
    <p data-xkar-menu-order-status role="status"></p>
</form>
