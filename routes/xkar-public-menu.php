<?php
use App\Support\XkarPublicMenu;
use App\Support\XkarLayoutDraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () use ($authorize) {
    Route::get('/admin/publishing/menu', function (Request $request) use ($authorize) {
        $authorize($request);
        $settings = XkarLayoutDraft::draft('public_menu');
        $items = XkarPublicMenu::items($settings, XkarPublicMenu::options());

        return view('xkar-cms.public-menu', compact('settings', 'items'));
    })->name('xkar.publishing.menu');

    Route::post('/admin/publishing/menu', function (Request $request) use ($authorize) {
        $authorize($request);
        $options = XkarPublicMenu::options();
        if ($request->has('catalogue_action')) {
            $action = $request->validate(['catalogue_action' => 'required|in:settings,links,details'])['catalogue_action'];
            $settings = XkarLayoutDraft::draft('public_menu');

            if ($action === 'details') {
                $details = $request->validate([
                    'menu_edit_type' => 'nullable|string|max:50',
                    'title' => 'required|string|max:80',
                    'description' => 'nullable|string|max:250',
                    'desktop_mode' => 'required|in:off,top,sidebar,bottom',
                    'mobile_mode' => 'required|in:off,top,sidebar,bottom',
                    'bottom_bar_style' => 'nullable|in:above,left,right,labels,icons',
                ]);
                $id = $details['menu_edit_type'] ?? null;
                if ($id !== null && $id !== '') {
                    abort_unless(isset(\App\Support\XkarMenuLayouts::catalogue($settings)[$id]), 404);
                } else {
                    $id = 'menu-'.\Illuminate\Support\Str::uuid();
                    $settings['menu_lists'][$id] = [];
                }
                $settings['menu_catalogue'][$id] = [
                    'title' => $details['title'],
                    'description' => $details['description'] ?? '',
                    'bottom_bar_style' => $details['bottom_bar_style'] ?? ($settings['menu_catalogue'][$id]['bottom_bar_style'] ?? 'above'),
                ];
                foreach (['desktop', 'mobile'] as $device) {
                    $mode = $details[$device.'_mode'];
                    if ($mode !== 'off' || \App\Support\XkarMenuLayouts::assignedMenu($settings, $device)['id'] === $id) {
                        $settings['device_menus'][$device] = ['id' => $id, 'type' => $mode];
                    }
                }
                $destination = route('xkar.publishing.menu', ['edit' => $id]);
            } elseif ($action === 'settings') {
                $types = ['current', ...array_keys(\App\Support\XkarMenuLayouts::TYPES)];
                $data = $request->validate([
                    'menu_types' => 'required|array:desktop,mobile',
                    'menu_types.desktop' => ['required', \Illuminate\Validation\Rule::in($types)],
                    'menu_types.mobile' => ['required', \Illuminate\Validation\Rule::in($types)],
                    'mobile_scroll' => 'required|boolean',
                    'mobile_nav_limit' => 'sometimes|integer|between:3,8',
                ]);
                foreach ($data['menu_types'] as $device => $type) {
                    if ($type !== \App\Support\XkarMenuLayouts::assignedType($settings, $device)) {
                        unset($settings['device_menus'][$device]);
                    }
                }
                $settings['menu_types'] = $data['menu_types'];
                $settings['mobile_scroll'] = (bool) $data['mobile_scroll'];
                $settings['mobile_nav_limit'] = (int) ($data['mobile_nav_limit'] ?? ($settings['mobile_nav_limit'] ?? 5));
                $destination = route('xkar.publishing.menu', ['tab' => 'settings']);
            } else {
                $type = $request->validate([
                    'menu_edit_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\XkarMenuLayouts::catalogue($settings)))],
                    'menu_lists' => 'sometimes|array',
                ])['menu_edit_type'];
                $validationType = isset(\App\Support\XkarMenuLayouts::TYPES[$type]) ? $type : 'top';
                $request->merge([
                    'menu_types' => $settings['menu_types'] ?? ['desktop' => 'current', 'mobile' => 'current'],
                    'menu_lists' => [$validationType => $request->input("menu_lists.$type", [])],
                ]);
                $validated = \App\Support\XkarMenuLayouts::save($request, $settings, $options);
                $settings['menu_lists'][$type] = $validated['menu_lists'][$validationType];
                $destination = route('xkar.publishing.menu', ['edit' => $type]);
            }

            XkarLayoutDraft::save('public_menu', $settings);

            return redirect($destination, 303)->with('saved', 'Navigation draft saved.');
        }
        $data = $request->validate([
            'mobile_scroll' => 'sometimes|boolean',
            'mobile_scroll_layout' => 'sometimes|in:home,home-account',
            'menu_name' => 'required|string|max:80',
            'items' => 'required|array:'.implode(',', array_keys($options)),
            'items.*' => 'required|array:label,position,enabled',
            'items.*.label' => 'required|string|max:160',
            'items.*.position' => 'required|integer|min:0|max:10000',
            'items.*.enabled' => 'nullable|boolean',
        ]);
        $settings = XkarLayoutDraft::draft('public_menu');
        $settings['name'] = $data['menu_name'];
        if (array_key_exists('mobile_scroll', $data)) {
            $settings['mobile_scroll'] = (bool) $data['mobile_scroll'];
        }
        if (isset($data['mobile_scroll_layout'])) {
            $settings['mobile_scroll_layout'] = $data['mobile_scroll_layout'];
        }
        foreach ($data['items'] as $id => $item) {
            $settings['items'][$id] = [
                'label' => $item['label'],
                'position' => (int) $item['position'],
                'enabled' => (bool) ($item['enabled'] ?? false),
            ];
        }
        $settings = \App\Support\XkarMenuLayouts::save($request, $settings, $options);
        XkarLayoutDraft::save('public_menu', $settings);

        return back()->with('saved', 'Navigation draft saved.');
    });
});
