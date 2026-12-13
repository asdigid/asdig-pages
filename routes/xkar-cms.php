<?php

use App\Support\XkarEditorialActivity;
use App\Support\XkarPublishing;
use App\Support\XkarWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;


$sections = ['pages' => 'Pages', 'stories' => 'Stories', 'portfolio' => 'Portfolio'];
$entryQuery = static fn ($kind) => XkarWorkflow::entries()->where('kind', $kind);
$authorize = static function (Request $request): void {
    \App\Support\XkarAccess::authorize($request);
};

Route::middleware('auth')->prefix('admin')->group(function () use ($sections, $entryQuery, $authorize) {
    Route::get('/', function (Request $request) {
        $landing = \App\Support\XkarAccess::landing($request->user()->getAuthIdentifier());
        abort_if($landing === null, 403);
        return redirect()->to(url($landing));
    });

    Route::get('dashboard', function (Request $request) use ($authorize, $sections) {
        $authorize($request);
        $content = XkarWorkflow::entries()->whereIn('kind', array_keys($sections));
        $totals = (clone $content)->selectRaw('kind, published, count(*) as total')
            ->groupBy('kind', 'published')->get()->groupBy('kind')
            ->map(fn ($group) => $group->pluck('total', 'published'));
        $queueCounts = [];
        foreach (['review', 'changes', 'ready', 'scheduled'] as $status) {
            $queueCounts[$status] = XkarWorkflow::filterStatus(clone $content, $status)->count();
        }
        $recent = $content->orderByDesc('updated_at')->orderByDesc('id')
            ->limit(8)->get(['id', 'kind', 'title', 'published', 'review_state', 'scheduled_at', 'updated_at']);

        return view('xkar-cms.dashboard', compact('sections', 'totals', 'recent', 'queueCounts'));
    })->name('xkar.admin.dashboard');

    Route::get('settings', function (Request $request) use ($authorize, $sections) {
        $authorize($request);
        $description = DB::table('xkar_cms_settings')->where('key', 'site_description')->value('value');
        return view('xkar-cms.admin', compact('sections', 'description') + ['kind' => 'settings']);
    });
    Route::post('settings', function (Request $request) use ($authorize) {
        $authorize($request);
        $editorFormat = $request->validate([
            \App\Support\XkarEditorFormat::SETTING => [
                'sometimes', 'required', 'string',
                \Illuminate\Validation\Rule::in(array_keys(\App\Support\XkarEditorFormat::OPTIONS)),
            ],
        ]);
        $data = $request->validate(['description' => 'nullable|string|max:160']);
        $storySettings = $request->validate([
            'stories_per_page' => 'required|integer|min:1|max:100',
            'featured_story_limit' => 'required|integer|min:0|max:3',
        ]);
        DB::table('xkar_cms_settings')->upsert(
            [['key' => 'site_description', 'value' => $data['description'] ?? '']], ['key'], ['value']
        );
        $rows = [];
        foreach ($storySettings as $key => $value) {
            $rows[] = ['key' => $key, 'value' => (string) $value];
        }
        DB::table('xkar_cms_settings')->upsert($rows, ['key'], ['value']);

        if (isset($editorFormat[\App\Support\XkarEditorFormat::SETTING])) {
            DB::table('xkar_cms_settings')->upsert([[
                'key' => \App\Support\XkarEditorFormat::SETTING,
                'value' => $editorFormat[\App\Support\XkarEditorFormat::SETTING],
            ]], ['key'], ['value']);
        }

        return back()->with('saved', 'Settings saved.');
    });

    Route::get('{kind}/{id?}', function (Request $request, string $kind, ?int $id = null) use ($authorize, $sections, $entryQuery) {
        $authorize($request);
        $entry = $id === null ? null : $entryQuery($kind)->where('id', $id)->first();
        abort_if($id !== null && $entry === null, 404);
        $actorId = $request->user()->getAuthIdentifier();
        $level = \App\Support\XkarAccess::level($actorId, $kind);
        if ($id !== null) {
            \App\Support\XkarAccess::authorizeEntry($entry, $level, $actorId);
        }
        $query = $entryQuery($kind);
        \App\Support\XkarAccess::restrictEntries($query, $level, $actorId);
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(array_keys(XkarWorkflow::STATUSES))],
        ]);
        $term = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        if ($term !== '') {
            $query->where(function ($matching) use ($term) {
                $matching->where('title', 'like', '%'.$term.'%')->orWhere('slug', 'like', '%'.$term.'%');
            });
        }
        if ($status !== '') {
            XkarWorkflow::filterStatus($query, $status);
        }

        if ($kind === 'stories') {
            $storyFilters = $request->validate([
                'category' => ['nullable', 'regex:/\A(?:uncategorized|[1-9][0-9]{0,17})\z/'],
                'featured' => 'nullable|in:yes,no',
            ]);
            $category = $storyFilters['category'] ?? null;
            if ($category === 'uncategorized') {
                $query->whereNull('story_category_id');
            } elseif ($category !== null) {
                $query->where('story_category_id', $category);
            }
            if (isset($storyFilters['featured'])) {
                $query->where('featured', $storyFilters['featured'] === 'yes');
            }
        }

        $hierarchy = '';
        if ($kind === 'pages') {
            $pageFilters = $request->validate(['hierarchy' => 'nullable|in:top,child']);
            $hierarchy = $pageFilters['hierarchy'] ?? '';
            if ($hierarchy === 'top') {
                $query->whereNull('parent_id');
            } elseif ($hierarchy === 'child') {
                $query->whereNotNull('parent_id');
            }
        }

        $pageSize = $request->validate([
            'per_page' => $kind === 'pages' ? 'nullable|in:all,10,20,50' : 'nullable|in:10,20,50',
        ]);
        $perPage = $pageSize['per_page'] ?? ($kind === 'pages' ? 'all' : '20');

        $contentSortColumns = [
            'title' => 'title', 'slug' => 'slug', 'status' => 'published', 'updated' => 'updated_at',
        ];
        if ($kind === 'stories') {
            $contentSortColumns += ['category' => 'category', 'featured' => 'featured'];
        } else {
            $contentSortColumns += ['order' => 'display_order'];
        }
        $sorting = $request->validate([
            'sort' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys($contentSortColumns))],
            'direction' => 'nullable|in:asc,desc',
        ]);
        $sort = $sorting['sort'] ?? null;
        if ($sort !== null) {
            $column = $sort === 'category'
                ? DB::table('xkar_story_categories')->select('name')
                    ->whereColumn('id', 'xkar_cms_entries.story_category_id')->limit(1)
                : $contentSortColumns[$sort];
            $query->orderBy($column, $sorting['direction'] ?? 'asc');
        }

        $pageParents = $kind === 'pages'
            ? $entryQuery('pages')->whereNull('parent_id')->pluck('title', 'id')
            : collect();
        if ($kind === 'pages' && $level >= 3 && $term === '' && $status === '' && $hierarchy === '') {
            if ($sort === null) {
                $query->orderBy('display_order');
            }
            $ordered = $query->orderBy('id')->get();
            $children = $ordered->whereNotNull('parent_id')->groupBy('parent_id');
            $groups = $ordered->whereNull('parent_id')->map(fn ($parent) =>
                collect([$parent])->concat($children->get($parent->id, [])));
            $entries = $perPage === 'all'
                ? $groups->collapse()->values()
                : \App\Support\XkarPageListPagination::paginate($groups, (int) $perPage, $request);
        } else {
            $listQuery = $sort === null
                ? $query->orderByDesc('updated_at')->orderByDesc('id')
                : $query->orderBy('id');
            $entries = $perPage === 'all'
                ? $listQuery->get()
                : $listQuery->paginate((int) $perPage)->withQueryString();
        }

        $editorMode = $entry !== null || $request->boolean('editor') || (session()->get('errors')?->getBag('default')->any() ?? false);
        $editorialEvents = $entry
            ? DB::table('xkar_cms_activity')->where('entry_id', $entry->id)->latest('id')->limit(10)->get()
            : collect();
        $data = compact('sections', 'kind', 'entry', 'entries', 'pageParents', 'editorMode', 'editorialEvents');
        if ($request->ajax()) {
            return response()->view('xkar-cms.table', $data)->header('X-XKAR-CMS-Table', '1')
                ->header('Cache-Control', 'private, no-store');
        }
        return view('xkar-cms.admin', $data);
    })->whereIn('kind', array_keys($sections))->whereNumber('id');

    Route::get('{kind}/{id}/preview', function (Request $request, string $kind, int $id) use ($authorize, $entryQuery) {
        $authorize($request);
        $entry = $entryQuery($kind)->where('id', $id)->first();
        abort_if($entry === null, 404);
        $actorId = $request->user()->getAuthIdentifier();
        \App\Support\XkarAccess::authorizeEntry($entry, \App\Support\XkarAccess::level($actorId, $kind), $actorId);
        return response()->view('xkar-cms.entry', ['entry' => $entry, 'preview' => true])
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex');
    })->whereIn('kind', array_keys($sections))->whereNumber('id');

    Route::post('{kind}/{id?}', function (Request $request, string $kind, ?int $id = null) use ($authorize, $entryQuery) {
        $authorize($request);
        $actorId = $request->user()->getAuthIdentifier();
        $level = \App\Support\XkarAccess::level($actorId, $kind);
        if ($id !== null) {
            $current = $entryQuery($kind)->where('id', $id)->first();
            \App\Support\XkarAccess::authorizeEntry($current, $level, $actorId);
        }
        $intent = $request->validate(['intent' => 'nullable|in:save,preview,review,approve'])['intent'] ?? 'save';
        abort_if($intent === 'approve' && ($level < 2 || $id === null), 403);
        $nextReview = match ($intent) {
            'review' => 'in_review',
            'approve' => 'ready',
            default => 'draft',
        };
        $editorState = $request->validate([
            'editor_version' => ['nullable', 'string', 'size:64', 'regex:/\A[a-f0-9]+\z/'],
            'editor_submission' => ['nullable', 'string', 'max:64', 'regex:/\A[a-zA-Z0-9-]+\z/'],
        ]);
        $slugRule = Rule::unique('xkar_cms_entries', 'slug')->where('kind', $kind);
        if ($id !== null) {
            $slugRule->ignore($id);
        }
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'slug' => ['required','string','max:120','regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slugRule],
            'summary' => 'nullable|string|max:500',
            'body' => 'required|string|max:30000',
            'published' => 'required|boolean',
        ]);
        # XKAR hierarchy
        if ($kind === 'pages') {
            $hierarchy = $request->validate(['parent_id' => 'nullable|integer|min:1']);
            $parentId = $hierarchy['parent_id'] ?? null;
            if ($parentId !== null && (string) $parentId !== (string) ($current->parent_id ?? '') && $level === 1) {
                $parent = $entryQuery('pages')->where('id', $parentId);
                \App\Support\XkarAccess::restrictParentOptions($parent, $level, $actorId);
                if (!$parent->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'parent_id' => 'Choose a published parent page or one of your own drafts.',
                    ]);
                }
            }
            if ($parentId !== null && (
                (int) $parentId === $id
                || !$entryQuery('pages')->whereNull('parent_id')->where('id', $parentId)->exists()
                || ($id !== null && $entryQuery('pages')->where('parent_id', $id)->exists())
            )) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'parent_id' => 'Choose a top-level page. Pages with children must stay at the top level.',
                ]);
            }
            $data['parent_id'] = $parentId;
        }
        if (in_array($kind, ['pages', 'portfolio'], true)) {
            $order = $request->validate(['display_order' => 'nullable|integer|min:0|max:1000000']);
            $data['display_order'] = $order['display_order'] ?? 100;
        }
        if ($kind === 'portfolio') {
            $data += $request->validate([
                'project_url' => 'nullable|url:http,https|max:2048',
                'screenshot_url' => 'nullable|url:http,https|max:2048',
            ]);
        }
        if ($kind === 'stories') {
            $storyFields = $request->validate([
                'story_category_id' => 'nullable|integer|exists:xkar_story_categories,id',
                'featured' => 'required|boolean',
                'story_tags' => 'nullable|string|max:500',
            ]);
            $data['story_category_id'] = $storyFields['story_category_id'] ?? null;
            $data['featured'] = $storyFields['featured'];
            $data['story_tags'] = $storyFields['story_tags'] ?? null;
        }
        $data += $request->validate([
            'body_format' => (in_array($kind, ['pages', 'stories'], true) ? 'required|in:plain,markdown,rich' : 'required|in:plain,markdown'),
            'seo_title' => 'nullable|string|max:160',
            'seo_description' => 'nullable|string|max:160',
            'cover_path' => 'nullable|string|exists:xkar_cms_media,path',
        ]);
        // XKAR page section appearance
        if ($kind === 'pages' && $request->boolean('section_appearance_reset')) {
            $data['section_appearance'] = null;
        } elseif ($kind === 'pages' && $request->has('section_appearance')) {
            $appearance = $request->validate([
                'section_appearance' => ['array:width,color,image,overlay,height_mode,height,child_layout,child_autoplay,content_width'],
                'section_appearance.child_layout' => ['nullable', 'in:cards,carousel,slider'],
                'section_appearance.child_autoplay' => ['nullable', 'in:default,on,off'],
                'section_appearance.content_width' => ['nullable', 'in:fixed,fluid'],
                'section_appearance.width' => ['nullable', 'in:contained,full-background,full-content'],
                'section_appearance.color' => ['nullable', 'regex:/\A#[0-9a-f]{6}\z/i'],
                'section_appearance.image' => ['nullable', 'integer', 'exists:xkar_cms_media,id'],
                'section_appearance.height_mode' => ['nullable', 'in:fixed'],
                'section_appearance.height' => ['exclude_unless:section_appearance.height_mode,fixed', 'required', 'integer', 'min:180', 'max:1600'],
                'section_appearance.overlay' => ['nullable', 'integer', 'min:0', 'max:90'],
            ])['section_appearance'];
            if (empty($appearance['image'])) {
                unset($appearance['overlay']);
            }
            if (($appearance['child_autoplay'] ?? null) === 'default') {
                unset($appearance['child_autoplay']);
            }
            $appearance = array_filter($appearance, static fn ($value) => $value !== null && $value !== '');
            $data['section_appearance'] = $appearance ? json_encode($appearance, JSON_THROW_ON_ERROR) : null;
        }

        if (in_array($kind, ['pages', 'stories'], true)) {
            $timestamp = $request->validate(['published_at' => 'nullable|date_format:Y-m-d\TH:i']);
            if (!empty($timestamp['published_at'])) {
                $data['published_at'] = str_replace('T', ' ', $timestamp['published_at']).':00';
            }
            if ($data['body_format'] === 'rich') {
                $data['body'] = \App\Support\XkarRichText::clean($data['body']);
                if (mb_strlen($data['body']) > 30000 || strlen($data['body']) > 65535) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Keep content within 30,000 characters, including formatting.']);
                }
                $text = html_entity_decode(strip_tags($data['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (!preg_match('/[^\s\p{Z}\x{200B}]/u', $text) && !str_contains($data['body'], '<img ')) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Enter some content.']);
                }
            }
        }
        if ($kind === 'stories' && $request->boolean('story_images_present')) {
            $data['story_images'] = \App\Support\XkarStoryImages::fromRequest($request);
        }
        abort_if($level < 3 && (bool) $data['published'], 403);
        if (in_array($intent, ['review', 'approve'], true) && $data['published']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'published' => 'Save as a draft before submitting or approving it for review.',
            ]);
        }
        if ($intent === 'preview') {
            // XKAR page section viewport preview
            if ($kind === 'pages') {
                $previewEntry = (object) ($data + ['kind' => $kind, 'parent_id' => null, 'id' => $id]);

                return response()->view('xkar-cms.section-appearance-preview', [
                    'entry' => $previewEntry,
                    'preview' => true,
                ])->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex');
            }

            $entry = (object) ($data + ['kind' => $kind, 'parent_id' => null, 'id' => $id]);
            return response()->view('xkar-cms.entry', ['entry' => $entry, 'preview' => true])
                ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex');
        }

        $id = DB::transaction(function () use ($id, $kind, $data, $entryQuery, $request, $actorId, $level, $intent, $nextReview, $editorState) {
            if ($kind === 'pages' && $data['parent_id'] !== null
                && !$entryQuery('pages')->whereNull('parent_id')->where('id', $data['parent_id'])->lockForUpdate()->first()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'parent_id' => 'That parent page is no longer available.',
                ]);
            }
            $data['review_state'] = $nextReview;
            $data['scheduled_at'] = $data['scheduled_by'] = $data['schedule_error'] = null;
            $data['updated_at'] = now();
            if ($id === null) {
                if (in_array($kind, ['pages', 'stories'], true) && $data['published'] && !isset($data['published_at'])) {
                    $data['published_at'] = $data['updated_at'];
                }
                $id = DB::table('xkar_cms_entries')->insertGetId($data + ['kind' => $kind, 'created_at' => now(), 'created_by' => $actorId]);
                XkarEditorialActivity::recordSave((object) (['kind' => $kind, 'id' => $id] + $data), $intent, null, $request->user());

                return $id;
            }

            $previous = $entryQuery($kind)->where('id', $id)->lockForUpdate()->first();
            \App\Support\XkarAccess::authorizeEntry($previous, $level, $actorId);
            if (isset($editorState['editor_version'])
                && !hash_equals(XkarEditorialActivity::version($previous), $editorState['editor_version'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'editor_version' => 'A newer version was saved while you were editing. Open the saved version in another tab and compare it with your edits before saving again.',
                ]);
            }
            if ($previous->review_state === 'changes_requested' && $data['published']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'published' => 'Submit the revised draft for review before publishing.',
                ]);
            }
            if ($intent === 'save' && !$data['published'] && $previous->review_state === 'changes_requested') {
                $data['review_state'] = 'changes_requested';
            }
            if ($intent === 'approve' && ($previous->review_state !== 'in_review' || $previous->published)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'intent' => 'Only a draft submitted for review can be approved.',
                ]);
            }
            if (in_array($kind, ['pages', 'stories'], true) && $data['published'] && !$previous->published
                && !isset($data['published_at']) && empty($previous->published_at)) {
                $data['published_at'] = $data['updated_at'];
            }
            XkarWorkflow::revision($previous, $request->user()->name);
            XkarPublishing::preservePaths($previous, (object) ($data + (array) $previous));
            $entryQuery($kind)->where('id', $id)->update($data);
            XkarEditorialActivity::recordSave((object) ($data + (array) $previous), $intent, $previous, $request->user());

            return $id;
        }, 3);

        $message = match ($intent) {
            'review' => 'Draft submitted for review.',
            'approve' => 'Draft approved for publishing.',
            default => 'Content saved.',
        };
        return redirect("/admin/$kind/$id")->with('saved', $message)->with('editor_saved', [
            'path' => '/'.$request->path(), 'submission' => $editorState['editor_submission'] ?? null,
        ]);
    })->whereIn('kind', array_keys($sections))->whereNumber('id');
});

Route::get('stories', function () use ($entryQuery) {
    $storedLimit = DB::table('xkar_cms_settings')->where('key', 'stories_per_page')->value('value');
    $perPage = max(1, min(100, (int) ($storedLimit ?? 12)));
    $entries = $entryQuery('stories')->where('published', true)
        ->orderByDesc('featured')->latest('created_at')->orderByDesc('id')->paginate($perPage);
    return view('xkar-cms.stories', compact('entries'));
});

Route::get('{kind}/{slug}', function (string $kind, string $slug) use ($entryQuery) {
    $entry = $entryQuery($kind)->where('slug', $slug)->where('published', true)->first();
    if ($entry === null) {
        return \App\Support\XkarPublishing::redirect("/$kind/$slug");
    }
    if ($kind === 'pages' && $entry->parent_id !== null) {
        $parent = $entryQuery('pages')->whereNull('parent_id')->where('published', true)
            ->where('id', $entry->parent_id)->first();
        if ($parent === null) {
            return XkarPublishing::redirect("/$kind/$slug");
        }
        return redirect()->route('xkar.pages.child', [$parent->slug, $entry->slug], 301);
    }
    return view('xkar-cms.entry', compact('entry'));
})->whereIn('kind', array_keys($sections))->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');

Route::get('/dashboard', function () {
    /* XKAR user dashboard gate */
    if (\App\Support\XkarUserDashboard::isAdmin(auth()->user())) {
        return redirect(\App\Support\XkarUserDashboard::accountUrl());
    }
    if (!\App\Support\XkarUserDashboard::enabled()) {
        return redirect(\App\Support\XkarUserDashboard::memberFallback());
    }
    return response()->view('xkar-cms.website-dashboard')->header('Cache-Control', 'private, no-store');
})
    ->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/xkar-page-hierarchy.php';

require __DIR__.'/xkar-cms-manage.php';

require __DIR__.'/xkar-story-categories.php';

require __DIR__.'/xkar-cms-publishing.php';

require __DIR__.'/xkar-cms-workflow.php';

require __DIR__.'/xkar-cms-editorial.php';

require __DIR__.'/xkar-dashboard-quick-draft.php';

require __DIR__.'/xkar-story-modal.php';
require __DIR__.'/xkar-public-menu.php';

Route::post('stories/{slug}/comments', function (Request $request, string $slug) use ($entryQuery) {
    abort_unless(DB::table('xkar_cms_settings')->where('key', 'story_comments_enabled')->value('value') === '1', 404);
    $story = $entryQuery('stories')->where('slug', $slug)->where('published', true)->first();
    abort_unless($story, 404);
    $data = $request->validateWithBag('storyComment', [
        'name' => 'required|string|max:80',
        'body' => 'required|string|max:3000',
    ]);
    DB::table('xkar_story_comments')->insert($data + [
        'entry_id' => $story->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
    ]);

    return redirect(url('stories/'.$story->slug).'#story-comments', 303)
        ->with('story_comment_sent', 'Comment submitted for review.');
})->middleware('throttle:5,1')->name('xkar.story.comment');

Route::middleware('auth')->prefix('admin/settings')->group(function () use ($authorize) {
    Route::post('story-discussion', function (Request $request) use ($authorize) {
        $authorize($request);
        $request->validate([
            'story_tags_visible' => 'sometimes|boolean',
            'story_comments_enabled' => 'sometimes|boolean',
        ]);
        DB::table('xkar_cms_settings')->upsert([
            ['key' => 'story_tags_visible', 'value' => $request->boolean('story_tags_visible') ? '1' : '0'],
            ['key' => 'story_comments_enabled', 'value' => $request->boolean('story_comments_enabled') ? '1' : '0'],
        ], ['key'], ['value']);

        return redirect(url('admin/settings').'#story-discussion', 303)->with('saved', 'Story discussion settings saved.');
    })->name('xkar.story.discussion.settings');

    Route::post('story-comments/{id}', function (Request $request, int $id) use ($authorize) {
        $authorize($request);
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        abort_unless(DB::table('xkar_story_comments')->where('id', $id)->exists(), 404);
        DB::table('xkar_story_comments')->where('id', $id)->update($data + ['updated_at' => now()]);

        $destination = $request->boolean('from_story_tools')
            ? route('xkar.admin.story-tools', 'comments') : url('admin/settings').'#story-discussion';

        return redirect($destination, 303)->with('saved', 'Comment updated.');
    })->whereNumber('id')->name('xkar.story.comment.moderate');
});

Route::get('admin/stories/tools/{tool}', function (Request $request, string $tool) use ($authorize, $entryQuery) {
    $authorize($request);
    $key = $tool === 'tags' ? 'story_tags_visible' : 'story_comments_enabled';
    $default = $tool === 'tags' ? '1' : '0';
    abort_unless((DB::table('xkar_cms_settings')->where('key', $key)->value('value') ?? $default) === '1', 404);
    $taggedStories = $tool === 'tags' ? $entryQuery('stories')->whereNotNull('story_tags')
        ->where('story_tags', '<>', '')->orderBy('title')->paginate(25) : null;

    return view('xkar-cms.story-tools', ['storyTool' => $tool, 'taggedStories' => $taggedStories]);
})->middleware('auth')->whereIn('tool', ['tags', 'comments'])->name('xkar.admin.story-tools');

Route::post('admin/settings/user-dashboard', function (Request $request) use ($authorize) {
    $authorize($request);
    $request->validate(['user_dashboard_enabled' => 'required|boolean']);
    DB::table('xkar_cms_settings')->upsert([
        ['key' => 'user_dashboard_enabled', 'value' => $request->boolean('user_dashboard_enabled') ? '1' : '0'],
    ], ['key'], ['value']);
    return redirect(url('admin/settings').'#accounts', 303)->with('saved', 'Account settings saved.');
})->middleware('auth')->name('xkar.user-dashboard.settings');

Route::post('admin/appearance/website-design', function (Request $request) use ($authorize) {
    $authorize($request);
    $data = $request->validate(['website_design' => ['required', \Illuminate\Validation\Rule::in(['current', ...array_keys(config('xkar-website-variants', []))])]]);
    DB::table('xkar_cms_settings')->upsert([
        ['key' => 'website_design', 'value' => $data['website_design']],
    ], ['key'], ['value']);

    return redirect(url('admin/appearance'), 303)->with('saved', 'Website theme saved.');
})->middleware('auth')->name('xkar.website-design.settings');

require __DIR__.'/xkar-stories-bulk.php';

require __DIR__.'/xkar-pages-bulk.php';

require __DIR__.'/xkar-cms-modules.php';
