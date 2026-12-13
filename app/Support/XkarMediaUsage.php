<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class XkarMediaUsage
{
    public static function library(): Builder
    {
        return DB::table('xkar_cms_media')->whereNull('archived_at');
    }

    public static function references(Collection $images): array
    {
        if ($images->isEmpty()) {
            return [];
        }

        $byPath = $images->keyBy('path');
        $byId = $images->keyBy('id');
        $references = [];
        $entries = DB::table('xkar_cms_entries')->select([
            'id', 'kind', 'title', 'deleted_at', 'published', 'created_by', 'body', 'cover_path',
            'story_images', 'section_appearance', 'screenshot_url', 'project_url',
        ]);
        foreach ($entries->lazyById(100) as $entry) {
            $used = [];
            $fields = ['body', 'cover_path', 'story_images', 'screenshot_url', 'project_url'];
            foreach ($fields as $field) {
                preg_match_all('/[a-f0-9-]{36}\.(?:jpg|jpeg|png|webp|gif)/i', (string) $entry->$field, $matches);
                foreach ($matches[0] as $path) {
                    if ($image = $byPath->get($path)) {
                        $used[$image->id] = true;
                    }
                }
            }

            $appearance = json_decode($entry->section_appearance ?? '{}', true);
            if ($image = $byId->get($appearance['image'] ?? 0)) {
                $used[$image->id] = true;
            }

            foreach (array_keys($used) as $imageId) {
                $references[$imageId][] = (object) [
                    'id' => $entry->id, 'kind' => $entry->kind, 'title' => $entry->title,
                    'deleted_at' => $entry->deleted_at, 'published' => $entry->published, 'created_by' => $entry->created_by,
                ];
            }
        }

        return $references;
    }

    public static function logoId(): int
    {
        return (int) DB::table('xkar_cms_settings')->where('key', 'website_logo_media_id')->value('value');
    }
}
