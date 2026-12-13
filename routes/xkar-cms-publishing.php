<?php

use App\Support\XkarAccess;
use App\Support\XkarLayoutDraft;
use App\Support\XkarMediaUsage;
use App\Support\XkarPublishing;
use App\Support\XkarWorkflow;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Route::middleware('auth')->prefix('admin')->group(function () use ($authorize, $entryQuery) {
    Route::get('publishing/website', function (Request $request) use ($authorize) {
        $authorize($request);
        $settings = XkarLayoutDraft::draft('publishing_home');
        $pages = XkarWorkflow::entries()->where('kind', 'pages')->orderBy('title')->get();

        return view('xkar-cms.website', compact('settings', 'pages'));
    })->name('xkar.publishing.website');

    Route::post('publishing/website', function (Request $request) use ($authorize) {
        $authorize($request);
        $settings = $request->validate([
            'order' => 'required|array:home,about,services,portfolio,news,contact',
            'hidden_sections' => 'nullable|array|max:5',
            'hidden_sections.*' => 'distinct|in:about,services,portfolio,news,contact',
            'order.*' => 'required|integer|min:0|max:999',
            'headings' => 'nullable|array:home,about,services,portfolio,news,contact',
            'headings.*' => 'nullable|string|max:160',
            'nav' => 'nullable|array|max:20',
            'nav.*' => ['integer', 'distinct', \Illuminate\Validation\Rule::exists('xkar_cms_entries', 'id')->where('kind', 'pages')->whereNull('deleted_at')],
            'hero_label' => 'nullable|string|max:60',
            'hero_section' => 'required|in:about,services,portfolio,news,contact',
        ]);
        if (in_array($settings['hero_section'], $settings['hidden_sections'] ?? [], true)) {
            throw ValidationException::withMessages(['hero_section' => 'Choose a visible section for the primary homepage button.']);
        }
        XkarLayoutDraft::save('publishing_home', $settings);

        return back()->with('saved', 'Homepage draft saved.');
    });

    Route::get('publishing/media', function (Request $request) use ($authorize) {
        $authorize($request);
        $filter = $request->validate(['filter' => 'nullable|in:active,missing-alt,archived'])['filter'] ?? 'active';
        $isAdmin = XkarAccess::context($request->user()->id)['admin'];
        abort_if($filter === 'archived' && !$isAdmin, 403);
        $query = $filter === 'archived'
            ? DB::table('xkar_cms_media')->whereNotNull('archived_at')
            : XkarMediaUsage::library();
        if ($filter === 'missing-alt') {
            $query->whereRaw("TRIM(COALESCE(alt, '')) = ''");
        }
        $media = $query->latest('id')->paginate(24)->withQueryString();
        $usage = XkarMediaUsage::references($media->getCollection());
        $logoId = XkarMediaUsage::logoId();

        return view('xkar-cms.media', compact('media', 'filter', 'usage', 'logoId', 'isAdmin'));
    })->name('xkar.publishing.media');

    Route::post('publishing/media', function (Request $request) use ($authorize) {
        $authorize($request);
        $data = $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'alt' => 'nullable|string|max:255',
        ]);
        $file = $data['image'];
        $path = Str::uuid().'.'.$file->extension();
        $disk = Storage::disk('local');
        abort_unless($disk->putFileAs('xkar-cms-media', $file, $path), 500);
        try {
            DB::table('xkar_cms_media')->insert([
                'path' => $path, 'name' => substr($file->getClientOriginalName(), 0, 255),
                'alt' => $data['alt'] ?? '', 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $error) {
            $disk->delete('xkar-cms-media/'.$path);
            throw $error;
        }


        if ($request->expectsJson()) {
            return response()->json([
                'path' => $path,
                'name' => substr($file->getClientOriginalName(), 0, 255),
                'url' => route('xkar.publishing.image', $path),
            ], 201);
        }

        return back()->with('saved', 'Image uploaded.');
    });

    Route::post('publishing/media/{id}/alt', function (Request $request, int $id) use ($authorize) {
        $authorize($request);
        $data = $request->validate(['alt' => 'nullable|string|max:255']);
        XkarMediaUsage::library()->where('id', $id)->update(['alt' => $data['alt'] ?? '', 'updated_at' => now()]);

        return back()->with('saved', 'Alt text saved.');
    })->whereNumber('id')->name('xkar.publishing.media.alt');

    Route::post('publishing/media/{id}/archive', function (Request $request, int $id) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        DB::transaction(function () use ($id) {
            $query = XkarMediaUsage::library()->where('id', $id);
            $image = (clone $query)->lockForUpdate()->first();
            abort_unless($image, 404);
            if (XkarMediaUsage::references(collect([$image])) || XkarMediaUsage::logoId() === $id) {
                throw ValidationException::withMessages(['media' => 'Remove the image from the listed content or site logo first.']);
            }
            $query->update(['archived_at' => now()]);
        }, 3);

        return back()->with('saved', 'Image archived. Public links and older revisions can still use the file.');
    })->whereNumber('id')->name('xkar.publishing.media.archive');

    Route::post('publishing/media/{id}/restore', function (Request $request, int $id) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $restored = DB::table('xkar_cms_media')->where('id', $id)->whereNotNull('archived_at')
            ->update(['archived_at' => null]);
        abort_unless($restored, 404);

        return back()->with('saved', 'Image restored to the Media Library.');
    })->whereNumber('id')->name('xkar.publishing.media.restore');

    Route::get('publishing/history/{id}', function (Request $request, int $id) use ($authorize) {
        $authorize($request);
        $entry = XkarWorkflow::entries()->find($id);
        abort_if($entry === null, 404);
        $query = DB::table('xkar_cms_revisions')->where('entry_id', $id)->latest('id');
        $versions = (clone $query)->get(['id', 'editor', 'created_at']);
        $revisions = $query->paginate(20);

        return view('xkar-cms.history', compact('entry', 'revisions', 'versions'));
    })->whereNumber('id')->name('xkar.publishing.history');

    Route::get('publishing/history/{id}/compare', function (Request $request, int $id) use ($authorize) {
        $authorize($request);
        $entry = XkarWorkflow::entries()->find($id);
        abort_unless($entry, 404);
        $input = $request->validate(['from' => 'required|integer|min:1', 'to' => 'required|integer|min:0|different:from']);
        $query = DB::table('xkar_cms_revisions')->where('entry_id', $id);
        $before = (clone $query)->find($input['from']);
        $after = (int) $input['to'] === 0 ? null : $query->find($input['to']);
        abort_unless($before && ((int) $input['to'] === 0 || $after), 404);
        $left = json_decode($before->snapshot, true, 512, JSON_THROW_ON_ERROR);
        $right = $after ? json_decode($after->snapshot, true, 512, JSON_THROW_ON_ERROR) : (array) $entry;
        $fields = [
            'title' => 'Title', 'slug' => 'Slug', 'summary' => 'Summary', 'body' => 'Content',
            'body_format' => 'Format', 'published' => 'Published', 'published_at' => 'Publication date',
            'review_state' => 'Review status', 'seo_title' => 'SEO title', 'seo_description' => 'SEO description',
            'cover_path' => 'Cover', 'parent_id' => 'Parent page', 'display_order' => 'Display order',
            'section_appearance' => 'Section appearance', 'story_images' => 'Story images',
            'story_category_id' => 'Category', 'story_tags' => 'Tags', 'featured' => 'Featured',
            'project_url' => 'Project URL', 'screenshot_url' => 'Screenshot URL',
        ];

        return view('xkar-cms.revision-compare', compact('entry', 'before', 'after', 'left', 'right', 'fields'));
    })->whereNumber('id')->name('xkar.publishing.compare');

    Route::post('publishing/history/{id}/restore', function (Request $request, int $id) use ($authorize) {
        $authorize($request);
        $revision = DB::table('xkar_cms_revisions')->find($id);
        abort_unless($revision && XkarWorkflow::entries()->where('id', $revision->entry_id)->exists(), 404);
        $snapshot = json_decode($revision->snapshot, true, 512, JSON_THROW_ON_ERROR);
        $copy = array_intersect_key($snapshot, array_flip([
            'kind', 'title', 'slug', 'summary', 'body', 'body_format', 'seo_title', 'seo_description',
            'cover_path', 'story_images', 'display_order', 'project_url', 'screenshot_url', 'story_tags',
            'section_appearance', 'story_category_id', 'featured',
        ]));
        $copy['slug'] = rtrim(substr($copy['slug'], 0, 100), '-').'-draft-'.strtolower(Str::random(10));
        $copy['published'] = false;
        $copy['created_by'] = $request->user()->id;
        if (!empty($copy['story_category_id']) && !DB::table('xkar_story_categories')->where('id', $copy['story_category_id'])->exists()) {
            $copy['story_category_id'] = null;
        }
        $copy['created_at'] = $copy['updated_at'] = now();
        $entryId = DB::table('xkar_cms_entries')->insertGetId($copy);

        return redirect("/admin/{$copy['kind']}/{$entryId}")->with('saved', 'Revision copied into a new draft.');
    })->whereNumber('id')->name('xkar.publishing.restore');
});

Route::get('site-media/{asset}', function (string $asset) {
    abort_unless(DB::table('xkar_cms_media')->where('path', $asset)->exists(), 404);
    $file = 'xkar-cms-media/'.$asset;
    abort_unless(Storage::disk('local')->exists($file), 404);

    return Storage::disk('local')->response($file, null, [
        'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('asset', '[a-f0-9-]{36}\.(?:jpg|jpeg|png|webp|gif)')->name('xkar.publishing.image');

Route::get('sitemap.xml', function () {
    $urls = collect(['/', '/portfolio', '/stories', '/contact']);
    foreach (XkarWorkflow::entries()->where('published', true)->cursor() as $entry) {
        $path = XkarPublishing::path($entry);
        if ($path !== null) {
            $urls->push($path);
        }
    }

    return response()->view('xkar-cms.sitemap', ['urls' => $urls->unique()], 200,
        ['Content-Type' => 'application/xml; charset=UTF-8']);
});

Route::middleware('auth')->prefix('admin/publishing/media')->group(function () use ($authorize) {
    Route::post('generate-thumbnail', function (Request $request) use ($authorize) {
        $authorize($request);
        $data = $request->validate(['title' => 'required|string|max:160', 'slug' => 'nullable|string|max:120']);

        return response()->json(\App\Support\XkarThumbnailArtwork::create($data['title'], $data['slug'] ?? ''), 201);
    })->name('xkar.publishing.thumbnail.generate');

    Route::post('fill-thumbnails', function (Request $request) use ($authorize) {
        $authorize($request);
        $count = 0;
        $entries = XkarWorkflow::entries()->whereIn('kind', ['stories', 'pages'])
            ->where(fn ($query) => $query->whereNull('cover_path')->orWhere('cover_path', ''));
        foreach ($entries->lazyById(100) as $entry) {
            if (\App\Support\XkarThumbnailArtwork::create($entry->title, $entry->slug, $entry->id)) {
                $count++;
            }
        }

        return back()->with('saved', "Added thumbnails to {$count} stories and pages.");
    })->name('xkar.publishing.thumbnail.fill');
});

require __DIR__.'/xkar-layout-drafts.php';
