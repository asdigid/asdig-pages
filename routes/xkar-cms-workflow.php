<?php

use App\Support\XkarAccess;
use App\Support\XkarEditorialActivity;
use App\Support\XkarPublishing;
use App\Support\XkarWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

Route::middleware('auth')->prefix('admin/publishing')->group(function () {
    Route::get('queue', function (Request $request) {
        $userId = $request->user()->id;
        $filters = $request->validate([
            'tab' => 'nullable|in:review,scheduled,recent',
            'section' => ['nullable', Rule::in(array_keys(XkarAccess::SECTIONS))],
        ]);
        $section = $filters['section'] ?? null;
        $tab = $filters['tab'] ?? 'review';
        $kinds = array_filter(array_keys(XkarAccess::SECTIONS), fn ($kind) =>
            ($section === null || $section === $kind) && XkarAccess::level($userId, $kind) > 0);
        abort_unless($kinds, 403);

        $query = XkarWorkflow::entries()->where(function ($sections) use ($userId, $kinds) {
            foreach ($kinds as $kind) {
                $level = XkarAccess::level($userId, $kind);
                $sections->orWhere(function ($group) use ($userId, $kind, $level) {
                    $group->where('kind', $kind);
                    XkarAccess::restrictEntries($group, $level, $userId);
                });
            }
        });
        $query = match ($tab) {
            'review' => $query->where('published', false)->whereNull('scheduled_at')
                ->whereIn('review_state', ['in_review', 'ready', 'changes_requested'])->latest('updated_at'),
            'scheduled' => $query->where('published', false)->whereNotNull('scheduled_at')->orderBy('scheduled_at'),
            'recent' => $query->where('published', true)->orderByRaw('COALESCE(published_at, updated_at) DESC'),
        };

        return view('xkar-cms.publishing-queue', [
            'section' => $section, 'tab' => $tab, 'entries' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    })->name('xkar.workflow.queue');

    Route::post('{kind}/{id}/schedule', function (Request $request, string $kind, int $id) {
        abort_if(XkarAccess::level($request->user()->id, $kind) < 3, 403);
        $input = $request->validate(['scheduled_at' => 'required|date_format:Y-m-d\TH:i']);
        $at = Carbon::createFromFormat('!Y-m-d\TH:i', $input['scheduled_at'], config('app.timezone'));
        if ($at->lte(now())) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a future publication time.']);
        }

        DB::transaction(function () use ($request, $kind, $id, $at) {
            $query = XkarWorkflow::entries()->where('kind', $kind)->where('id', $id);
            $entry = (clone $query)->lockForUpdate()->first();
            abort_unless($entry, 404);
            if ($entry->published) {
                throw ValidationException::withMessages(['scheduled_at' => 'Only saved drafts can be scheduled.']);
            }
            if ($entry->review_state === 'changes_requested') {
                throw ValidationException::withMessages(['scheduled_at' => 'Request a new review before scheduling this draft.']);
            }
            $query->update(['scheduled_at' => $at, 'scheduled_by' => $request->user()->id, 'schedule_error' => null]);
            XkarEditorialActivity::record($entry, 'scheduled', $request->user(), $at->toDateTimeString());
        }, 3);

        return back()->with('saved', 'Publication scheduled.');
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.workflow.schedule');

    Route::delete('{kind}/{id}/schedule', function (Request $request, string $kind, int $id) {
        abort_if(XkarAccess::level($request->user()->id, $kind) < 3, 403);
        DB::transaction(function () use ($request, $kind, $id) {
            $query = XkarWorkflow::entries()->where('kind', $kind)->where('id', $id)->whereNotNull('scheduled_at');
            $entry = (clone $query)->lockForUpdate()->first();
            if ($entry) {
                $query->update(['scheduled_at' => null, 'scheduled_by' => null, 'schedule_error' => null]);
                XkarEditorialActivity::record($entry, 'schedule_cancelled', $request->user());
            }
        }, 3);

        return back()->with('saved', 'Schedule cancelled.');
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.workflow.unschedule');

    Route::get('trash', function (Request $request) {
        $userId = $request->user()->id;
        $section = $request->validate([
            'section' => ['nullable', Rule::in(array_keys(XkarAccess::SECTIONS))],
        ])['section'] ?? null;
        $kinds = array_filter(array_keys(XkarAccess::SECTIONS), fn ($kind) =>
            ($section === null || $section === $kind) && XkarAccess::level($userId, $kind) >= 3);
        abort_unless($kinds, 403);
        return view('xkar-cms.trash', [
            'section' => $section,
            'entries' => DB::table('xkar_cms_entries')->whereIn('kind', $kinds)
                ->whereNotNull('deleted_at')->latest('deleted_at')->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    })->name('xkar.workflow.trash');

    Route::post('{kind}/{id}/trash', function (Request $request, string $kind, int $id) {
        abort_if(XkarAccess::level($request->user()->id, $kind) < 3, 403);
        DB::transaction(function () use ($request, $kind, $id) {
            $query = XkarWorkflow::entries()->where('kind', $kind)->where('id', $id);
            $entry = (clone $query)->lockForUpdate()->first();
            abort_unless($entry, 404);
            if ($kind === 'pages' && XkarWorkflow::entries()->where('kind', 'pages')->where('parent_id', $id)->exists()) {
                throw ValidationException::withMessages(['trash' => 'Move or trash this page’s children first.']);
            }
            XkarWorkflow::revision($entry, $request->user()->name);
            XkarPublishing::preservePaths($entry, (object) (['published' => false] + (array) $entry));
            $query->update([
                'deleted_at' => now(), 'published' => false, 'review_state' => 'draft',
                'scheduled_at' => null, 'scheduled_by' => null, 'schedule_error' => null,
            ]);
            XkarEditorialActivity::record($entry, 'trashed', $request->user());
        }, 3);

        return redirect(url("admin/$kind"))->with('saved', 'Moved to Trash.');
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.workflow.discard');

    Route::post('{kind}/{id}/restore', function (Request $request, string $kind, int $id) {
        abort_if(XkarAccess::level($request->user()->id, $kind) < 3, 403);
        DB::transaction(function () use ($request, $kind, $id) {
            $query = DB::table('xkar_cms_entries')->where('kind', $kind)->where('id', $id)->whereNotNull('deleted_at');
            $entry = (clone $query)->first();
            abort_unless($entry, 404);
            if ($kind === 'pages' && $entry->parent_id !== null
                && !XkarWorkflow::entries()->where('id', $entry->parent_id)->whereNull('parent_id')->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['trash' => 'Restore the parent page first.']);
            }
            $restored = $query->update(['deleted_at' => null, 'published' => false, 'updated_at' => now()]);
            abort_unless($restored, 404);
            XkarEditorialActivity::record($entry, 'restored', $request->user());
        }, 3);

        return redirect(url("admin/$kind/$id"))->with('saved', 'Restored as a draft.');
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.workflow.restore');
});

Route::middleware('auth')->prefix('admin/publishing')->group(function () {
    Route::get('redirects', function (Request $request) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $redirects = DB::table('xkar_cms_redirects')->orderBy('path')->paginate(25);
        $entries = XkarWorkflow::entries()->whereIn('id', $redirects->pluck('entry_id'))
            ->get()->keyBy('id');

        return view('xkar-cms.redirects', compact('redirects', 'entries'));
    })->name('xkar.workflow.redirects');

    Route::delete('redirects', function (Request $request) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $data = $request->validate(['path' => 'required|string|max:255']);
        DB::table('xkar_cms_redirects')->where('path', $data['path'])->delete();

        return back()->with('saved', 'Redirect removed.');
    })->name('xkar.workflow.redirects.delete');
});
