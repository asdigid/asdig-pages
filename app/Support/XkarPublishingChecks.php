<?php

namespace App\Support;

use DOMDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class XkarPublishingChecks
{
    public static function inspect(object $entry): array
    {
        $warnings = [];
        $path = XkarPublishing::path($entry);
        if ($path === null) {
            $warnings[] = 'Publish the parent page before publishing this child page.';
        }

        foreach (['seo_title' => 'SEO title', 'seo_description' => 'SEO description', 'cover_path' => 'Social preview image'] as $field => $label) {
            if (blank($entry->$field)) {
                $warnings[] = "$label is missing.";
            }
        }

        $images = XkarStoryImages::read($entry->story_images ?? null);
        if ($entry->cover_path) {
            $images[] = ['path' => $entry->cover_path, 'alt' => ''];
        }
        $library = DB::table('xkar_cms_media')->whereIn('path', array_column($images, 'path'))
            ->get(['path', 'alt', 'name'])->keyBy('path');
        foreach ($images as $image) {
            $asset = $library->get($image['path']);
            if (!$asset) {
                $warnings[] = "Media Library image unavailable: {$image['path']}";
            } elseif (blank($image['alt'] ?? '') && blank($asset->alt)) {
                $warnings[] = "Image has no alt text: {$asset->name}";
            }
        }

        $html = XkarPublishing::render($entry);
        $document = new DOMDocument();
        $document->loadHTML('<meta charset="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        foreach ($document->getElementsByTagName('img') as $image) {
            if (blank($image->getAttribute('alt'))) {
                $warnings[] = 'An image in the content has no alt text.';
            }
        }
        foreach ($document->getElementsByTagName('a') as $anchor) {
            $target = self::internalPath($anchor->getAttribute('href'), $path);
            if ($target && $target !== $path && !self::exists($target)) {
                $warnings[] = "Internal link does not resolve to public content: $target";
            }
        }

        return array_values(array_unique($warnings));
    }

    private static function internalPath(string $href, ?string $entryPath): ?string
    {
        $parts = parse_url(trim($href));
        if ($parts === false || empty($parts['path'])
            || (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true))
            || (isset($parts['host']) && strcasecmp($parts['host'], (string) parse_url(url('/'), PHP_URL_HOST)) !== 0)) {
            return null;
        }

        $path = $parts['path'];
        if (!str_starts_with($path, '/') && !isset($parts['host'])) {
            if ($entryPath === null) {
                return null;
            }
            $path = dirname($entryPath).'/'.$path;
        }
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return '/'.implode('/', $segments);
    }

    private static function exists(string $path): bool
    {
        if (preg_match('~^/(pages|stories|portfolio)/([a-z0-9-]+)(?:/([a-z0-9-]+))?$~D', $path, $match)) {
            $entries = XkarWorkflow::entries()->where('kind', $match[1])->where('published', true);
            if (isset($match[3])) {
                $parent = (clone $entries)->where('slug', $match[2])->whereNull('parent_id')->value('id');
                $entry = $match[1] === 'pages' && $parent
                    ? $entries->where('parent_id', $parent)->where('slug', $match[3])->first() : null;
            } else {
                $entry = $entries->where('slug', $match[2])->first();
            }
            if ($entry && XkarPublishing::path($entry) !== null) {
                return true;
            }
            $entryId = DB::table('xkar_cms_redirects')->where('path', $path)->value('entry_id');
            $destination = $entryId ? XkarWorkflow::entries()->where('published', true)->find($entryId) : null;

            return $destination && XkarPublishing::path($destination) !== null;
        }

        if (str_starts_with($path, '/site-media/')) {
            $filename = substr($path, strlen('/site-media/'));

            return DB::table('xkar_cms_media')->where('path', $filename)->exists()
                && \Illuminate\Support\Facades\Storage::disk('local')->exists('xkar-cms-media/'.$filename);
        }

        if (str_starts_with($path.'/', '/admin/')) {
            return false;
        }
        try {
            $request = Request::create($path, 'GET');
            $route = Route::getRoutes()->match($request);

            return !in_array('auth', $route->gatherMiddleware(), true);
        } catch (HttpExceptionInterface) {
            return false;
        }
    }
}
