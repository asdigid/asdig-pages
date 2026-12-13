<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class XkarPublishing
{
    public const SECTIONS = [
        'home' => 'Home', 'about' => 'About', 'services' => 'Services',
        'portfolio' => 'Portfolio', 'news' => 'Stories', 'contact' => 'Contact',
    ];

    public static function settings(): array
    {
        return XkarLayoutDraft::settings('publishing_home');
    }

    public static function sections(array $settings): array
    {
        $positions = array_replace(array_combine(array_keys(self::SECTIONS), range(0, 50, 10)),
            array_intersect_key($settings['order'] ?? [], self::SECTIONS));
        asort($positions, SORT_NUMERIC);

        return array_values(array_diff(array_keys($positions), $settings['hidden_sections'] ?? []));
    }

    public static function path(object $entry): ?string
    {
        if ($entry->kind === 'pages' && $entry->parent_id !== null) {
            $parent = XkarWorkflow::entries()->where('kind', 'pages')->where('id', $entry->parent_id)
                ->where('published', true)->whereNull('parent_id')->first();
            return $parent ? "/pages/{$parent->slug}/{$entry->slug}" : null;
        }

        return "/{$entry->kind}/{$entry->slug}";
    }

    public static function preservePaths(object $previous, object $updated): void
    {
        if (!$previous->published) {
            return;
        }
        $oldPath = self::path($previous);
        if ($oldPath === null || ($updated->published && $oldPath === self::path($updated))) {
            return;
        }

        $aliases = [['path' => $oldPath, 'entry_id' => $previous->id]];
        if ($previous->kind === 'pages' && $previous->parent_id === null) {
            foreach (XkarWorkflow::entries()->where('kind', 'pages')
                ->where('parent_id', $previous->id)->where('published', true)->pluck('slug', 'id') as $id => $slug) {
                $aliases[] = ['path' => "$oldPath/$slug", 'entry_id' => $id];
            }
        }
        DB::table('xkar_cms_redirects')->upsert($aliases, ['path'], ['entry_id']);
    }

    public static function redirect(string $oldPath)
    {
        $id = DB::table('xkar_cms_redirects')->where('path', $oldPath)->value('entry_id');
        $entry = $id ? XkarWorkflow::entries()->where('id', $id)->where('published', true)->first() : null;
        $path = $entry ? self::path($entry) : null;
        abort_if($path === null || $path === $oldPath, 404);

        return redirect()->to($path, 301);
    }

    public static function render(object $entry): string
    {
        if (($entry->body_format ?? 'plain') === 'rich') {
            return XkarRichText::clean($entry->body);
        }
        if (($entry->body_format ?? 'plain') !== 'markdown') {
            return '<p style="white-space:pre-wrap;overflow-wrap:anywhere">'.e($entry->body).'</p>';
        }

        return Str::markdown($entry->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
