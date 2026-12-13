<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class XkarMenuLayouts
{
    public const TYPES = ['top' => 'Main navigation', 'sidebar' => 'Sidebar', 'bottom' => 'Mobile navigation'];

    public static function catalogue(array $settings): array
    {
        $menus = [];
        foreach (self::TYPES as $id => $title) {
            $menus[$id] = ['title' => $title, 'description' => match ($id) {
                'top' => 'Links for the website header.',
                'sidebar' => 'Links shown in the sidebar.',
                'bottom' => 'Links for the mobile bottom bar.',
            }];
        }
        return array_replace($menus, $settings['menu_catalogue'] ?? []);
    }

    public static function assignedMenu(array $settings, string $device): array
    {
        return $settings['device_menus'][$device] ?? [
            'id' => self::assignedType($settings, $device),
            'type' => self::assignedType($settings, $device),
        ];
    }

    public static function assignedType(array $settings, string $device): string
    {
        $selected = $settings['menu_types'][$device] ?? 'current';
        return isset(self::TYPES[$selected]) ? $selected : ($device === 'mobile' ? 'bottom' : 'top');
    }

    public static function destinations(array $options): array
    {
        $destinations = $options + [
            'stories-index' => ['label' => 'Stories index', 'path' => '/stories'],
            'account' => ['label' => 'Account', 'path' => '/login'],
        ];
        foreach (['portfolio' => 'Portfolio', 'contact' => 'Contact'] as $slug => $label) {
            if (\Illuminate\Support\Facades\Route::has('xkar.'.$slug)) {
                $destinations[$slug.'-page'] = ['label' => $label.' page', 'path' => '/'.$slug];
            }
        }
        return $destinations;
    }

    public static function defaults(string $type, array $items): array
    {
        $key = $type === 'bottom' ? 'mobile_enabled' : 'enabled';
        $rows = [];
        foreach ($items as $id => $item) {
            if ($item[$key] ?? false) {
                $rows[] = ['source' => $id, 'label' => '', 'url' => '',
                    'pin' => $id === 'home' && $type === 'bottom' ? 'left' : 'none'];
            }
        }
        $rows[] = ['source' => 'account', 'label' => '', 'url' => '', 'pin' => 'right'];
        return $rows;
    }

    public static function save(Request $request, array $settings, array $options): array
    {
        if (!$request->has('menu_types')) {
            return $settings;
        }
        $data = $request->validate([
            'menu_types' => ['required', 'array:desktop,mobile'],
            'menu_types.desktop' => ['required', Rule::in(['current', ...array_keys(self::TYPES)])],
            'menu_types.mobile' => ['required', Rule::in(['current', ...array_keys(self::TYPES)])],
            'menu_lists' => ['sometimes', 'array:top,sidebar,bottom'],
            'menu_lists.*' => ['array', 'max:40'],
            'menu_lists.*.*' => ['array:source,label,url,pin,depth,icon,active'],
            'menu_lists.*.*.source' => ['required', Rule::in(['manual', ...array_keys(self::destinations($options))])],
            'menu_lists.*.*.label' => ['nullable', 'string', 'max:160'],
            'menu_lists.*.*.url' => ['nullable', 'string', 'max:500'],
            'menu_lists.*.*.icon' => ['nullable', 'string', Rule::in(['auto', ...array_keys(XkarMenuIcons::PATHS)])],
            'menu_lists.*.*.depth' => ['sometimes', 'integer', 'between:0,3'],
            'menu_lists.*.*.active' => ['sometimes', 'boolean'],
            'menu_lists.*.*.pin' => ['required', Rule::in(['none', 'left', 'right'])],
        ]);
        $validator = Validator::make([], []);
        $lists = [];
        foreach (self::TYPES as $type => $title) {
            $lists[$type] = [];
            $previousDepth = -1;
            foreach ($data['menu_lists'][$type] ?? [] as $index => $row) {
                $depth = (int) ($row['depth'] ?? 0);
                if ($depth > $previousDepth + 1) {
                    $validator->errors()->add("menu_lists.$type.$index.depth", 'A submenu link must follow a parent in the same menu.');
                }
                $previousDepth = $depth;
                $label = trim($row['label'] ?? '');
                $url = trim($row['url'] ?? '');
                if ($row['source'] === 'manual' && ($label === '' || !self::validUrl($url))) {
                    $validator->errors()->add("menu_lists.$type.$index.url",
                        "$title manual links need a label and a valid URL, site path, or section anchor.");
                }
                $lists[$type][] = ['source' => $row['source'], 'label' => $label,
                    'url' => $row['source'] === 'manual' ? $url : '', 'pin' => $row['pin'], 'depth' => $depth,
                    'icon' => $row['icon'] ?? 'auto', 'active' => (bool) ($row['active'] ?? true)];
            }
        }
        if ($validator->errors()->isNotEmpty()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }
        $settings['menu_types'] = $data['menu_types'];
        $settings['menu_lists'] = $lists;
        return $settings;
    }

    private static function validUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, chr(92))) {
            return false;
        }
        if (str_starts_with($url, '#') || (str_starts_with($url, '/') && !str_starts_with($url, '//'))) {
            return true;
        }
        return preg_match('~\Ahttps?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL);
    }

    public static function tree(array $rows, array $options): array
    {
        $tree = [];
        $parents = [];
        foreach ($rows as $row) {
            $depth = max(0, min(3, (int) ($row['depth'] ?? 0)));
            $parents = array_slice($parents, 0, $depth);
            $link = self::links([$row], $options)[0] ?? null;
            if ($link === null || ($depth > 0 && !isset($parents[$depth - 1]))) {
                continue;
            }
            $link['children'] = [];
            if ($depth === 0) {
                $tree[] = $link;
                $parents[0] = &$tree[array_key_last($tree)];
            } else {
                $parent = &$parents[$depth - 1];
                $parent['children'][] = $link;
                $parents[$depth] = &$parent['children'][array_key_last($parent['children'])];
                unset($parent);
            }
        }
        return $tree;
    }

    public static function links(array $rows, array $options): array
    {
        $destinations = self::destinations($options);
        $links = [];
        foreach ($rows as $row) {
            if (!(bool) ($row['active'] ?? true)) {
                continue;
            }
            $source = $row['source'];
            $destination = $destinations[$source] ?? null;
            if (!$destination && $source !== 'manual') {
                continue;
            }
            $path = $source === 'manual' ? $row['url'] : $destination['path'];
            if ($source === 'account') {
                $path = \App\Support\XkarUserDashboard::accountUrl();
            }
            if (!self::validUrl($path)) {
                continue;
            }
            $href = str_starts_with($path, '#') ? url('/').$path :
                (str_starts_with($path, '/') ? url($path) : $path);
            $links[] = ['href' => $href, 'label' => $row['label'] ?: ($destination['label'] ?? ''),
                'pin' => $row['pin'], 'path' => $path,
                'icon' => $row['icon'] ?? 'auto', 'icon_destination' => $destination['path'] ?? $path];
        }
        return $links;
    }
}
