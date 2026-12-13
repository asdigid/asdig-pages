<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class XkarThumbnailArtwork
{
    public static function create(string $title, string $slug, ?int $entryId = null): ?array
    {
        $topics = [
            'from-spreadsheet-to-app' => 0, 'clear-admin-interfaces' => 1, 'designing-a-small-cms' => 2,
            'about' => 3, 'services' => 4, 'wallet-top-up-review' => 5, 'inside-asdig-panel' => 6,
            'why-we-built-xkar' => 7, 'project-inquiries' => 8, 'how-we-work' => 9,
            'building-bayar' => 10, 'xkar-hero-business' => 11, 'xkar-hero-hosting' => 12,
            'xkar-hero-websites' => 13, 'before-moving-a-domain' => 14, 'backups-you-can-restore' => 15,
        ];

        $index = $topics[$slug] ?? ((int) sprintf('%u', crc32($slug ?: $title)) % 16);
        $asset = resource_path(sprintf('xkar-thumbnail-art/%02d.jpg', $index));
        if (!is_file($asset) || ($bytes = file_get_contents($asset)) === false) {
            throw new RuntimeException('Bundled artwork is missing.');
        }
        $path = Str::uuid().'.jpg';
        $file = 'xkar-cms-media/'.$path;
        $disk = Storage::disk('local');
        $name = Str::limit($title, 180, '').' thumbnail.jpg';

        if (!$disk->put($file, $bytes)) {
            throw new RuntimeException('Could not save Media Library artwork.');
        }
        try {
            $saved = DB::transaction(function () use ($entryId, $path, $name) {
                if ($entryId !== null && !XkarWorkflow::entries()->where('id', $entryId)
                    ->whereIn('kind', ['stories', 'pages'])
                    ->where(fn ($query) => $query->whereNull('cover_path')->orWhere('cover_path', ''))
                    ->update(['cover_path' => $path])) {
                    return false;
                }
                DB::table('xkar_cms_media')->insert([
                    'path' => $path, 'name' => $name, 'alt' => '',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                return true;
            });
        } catch (Throwable $error) {
            $disk->delete($file);
            throw $error;
        }

        if (!$saved) {
            $disk->delete($file);
            return null;
        }

        return ['path' => $path, 'name' => $name, 'url' => route('xkar.publishing.image', $path)];
    }
}
