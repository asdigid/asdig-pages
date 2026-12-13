<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class XkarPublicMenu
{
    public static function settings(): array
    {
        return XkarLayoutDraft::settings('public_menu');
    }

    public static function options(bool $visibleOnly = false): array
    {
        $items = [];
        $homepage = XkarPublishing::settings();
        $hidden = $visibleOnly ? ($homepage['hidden_sections'] ?? []) : [];
        foreach (XkarPublishing::SECTIONS as $id => $label) {
            if (in_array($id, $hidden, true)) {
                continue;
            }
            $items[$id] = ['label' => $label, 'path' => '#'.$id, 'enabled' => true, 'position' => count($items) * 10];
        }
        $legacy = array_map('intval', $homepage['nav'] ?? []);
        foreach (DB::table('xkar_cms_entries')->where('kind', 'pages')->where('published', true)->orderBy('title')->orderBy('id')->get() as $entry) {
            $path = XkarPublishing::path($entry);
            if ($path !== null) {
                $items['page-'.$entry->id] = [
                    'label' => $entry->title, 'path' => $path,
                    'enabled' => in_array((int) $entry->id, $legacy, true), 'position' => count($items) * 10,
                ];
            }
        }

        return $items;
    }

    public static function items(array $settings, array $options): array
    {
        foreach ($options as $id => &$item) {
            $item = array_replace($item, $settings['items'][$id] ?? []);
        }
        unset($item);
        uasort($options, static fn ($a, $b) => $a['position'] <=> $b['position']);

        return $options;
    }
}
