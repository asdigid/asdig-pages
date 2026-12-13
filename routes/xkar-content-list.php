<?php

use App\Support\XkarAccess;
use App\Support\XkarWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('admin/publishing/content', function (Request $request) {
    $userId = $request->user()->id;
    $sections = array_filter(XkarAccess::SECTIONS, fn ($kind) => XkarAccess::level($userId, $kind) > 0, ARRAY_FILTER_USE_KEY);
    abort_unless($sections, 403);

    $statuses = XkarWorkflow::STATUSES;
    $filters = $request->validate([
        'section' => ['nullable', Rule::in(array_keys($sections))],
        'q' => 'nullable|string|max:120',
        'author' => 'nullable|string|max:120',
        'status' => ['nullable', Rule::in(array_keys($statuses))],
        'sort' => 'nullable|in:newest,oldest,title',
    ]);
    $section = $filters['section'] ?? null;
    $scope = $section ? [$section => $sections[$section]] : $sections;
    $query = XkarWorkflow::entries()->where(function ($groups) use ($scope, $userId) {
        foreach ($scope as $kind => $label) {
            $groups->orWhere(function ($group) use ($kind, $userId) {
                $group->where('kind', $kind);
                XkarAccess::restrictEntries($group, XkarAccess::level($userId, $kind), $userId);
            });
        }
    });

    if (filled($filters['q'] ?? null)) {
        $term = '%'.$filters['q'].'%';
        $query->where(fn ($entry) => $entry->whereLike('title', $term)->orWhereLike('slug', $term));
    }

    $query->leftJoin('users as author', 'author.id', '=', 'xkar_cms_entries.created_by');
    if (filled($filters['author'] ?? null)) {
        $query->whereLike('author.name', '%'.$filters['author'].'%');
    }

    $status = $filters['status'] ?? null;
    if ($status !== null) {
        XkarWorkflow::filterStatus($query, $status);
    }

    $sort = $filters['sort'] ?? 'newest';
    match ($sort) {
        'title' => $query->orderBy('xkar_cms_entries.title'),
        'oldest' => $query->orderBy('xkar_cms_entries.updated_at'),
        default => $query->orderByDesc('xkar_cms_entries.updated_at'),
    };
    $entries = $query->orderByDesc('xkar_cms_entries.id')->paginate(25, [
        'xkar_cms_entries.*', 'author.name as author_name',
    ])->withQueryString();
    $isAdmin = XkarAccess::context($userId)['admin'];

    return response()->view('xkar-cms.content-list', compact('entries', 'sections', 'section', 'statuses', 'filters', 'sort', 'isAdmin'))
        ->header('Cache-Control', 'private, no-store');
})->middleware('auth')->name('xkar.content.index');
