<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class XkarStoryImages
{
    public const MAX_IMAGES = 40;

    public static function fromRequest(Request $request): ?string
    {
        $data = $request->validate([
            'story_images' => 'nullable|array|max:'.self::MAX_IMAGES,
            'story_images.*' => 'required|array:path,alt,caption',
            'story_images.*.path' => 'nullable|string|max:100|exists:xkar_cms_media,path',
            'story_images.*.alt' => 'nullable|string|max:255',
            'story_images.*.caption' => 'nullable|string|max:500',
        ]);

        $images = [];
        foreach ($data['story_images'] ?? [] as $row) {
            if (!empty($row['path'])) {
                $images[] = [
                    'path' => $row['path'],
                    'alt' => $row['alt'] ?? '',
                    'caption' => $row['caption'] ?? '',
                ];
            }
        }

        return $images === [] ? null : json_encode($images, JSON_THROW_ON_ERROR);
    }

    public static function read(?string $stored): array
    {
        $rows = json_decode($stored ?? '[]', true);
        if (!is_array($rows)) {
            return [];
        }

        return array_values(array_filter(
            array_slice($rows, 0, self::MAX_IMAGES),
            static fn ($row) => is_array($row) && is_string($row['path'] ?? null)
        ));
    }

    public static function forDisplay(?string $stored): array
    {
        $rows = self::read($stored);
        if ($rows === []) {
            return [];
        }

        $media = DB::table('xkar_cms_media')->whereIn('path', array_column($rows, 'path'))
            ->get(['path', 'alt'])->keyBy('path');

        $images = [];
        foreach ($rows as $row) {
            $asset = $media->get($row['path']);
            if ($asset === null) {
                continue;
            }
            $images[] = [
                'url' => route('xkar.publishing.image', $asset->path),
                'alt' => ($row['alt'] ?? '') ?: ($asset->alt ?? ''),
                'caption' => $row['caption'] ?? '',
            ];
        }

        return $images;
    }
}
