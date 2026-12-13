<?php

use App\Support\XkarAccess;
use App\Support\XkarEditorialActivity;
use App\Support\XkarLiveUpdates;
use App\Support\XkarPublishing;
use App\Support\XkarPublishingChecks;
use App\Support\XkarRichText;
use App\Support\XkarWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

$editableEntry = static function (Request $request, string $kind, int $id) {
    $entry = XkarWorkflow::entries()->where('kind', $kind)->find($id);
    $actorId = $request->user()->id;
    XkarAccess::authorizeEntry($entry, XkarAccess::level($actorId, $kind), $actorId);

    return $entry;
};

Route::middleware('auth')->prefix('admin/publishing')->group(function () use ($editableEntry) {
    Route::get('activity', function (Request $request) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $events = DB::table('xkar_cms_activity')->latest('id')->paginate(25);
        $health = XkarEditorialActivity::schedulerStatus();
        $overdue = XkarWorkflow::entries()->where('published', false)->where('scheduled_at', '<=', now())->count()
            + XkarLiveUpdates::proposals()->where('state', 'scheduled')->where('scheduled_at', '<=', now())->count();

        return view('xkar-cms.editorial-activity', compact('events', 'health', 'overdue'));
    })->name('xkar.editorial.activity');

    Route::get('content-health', function (Request $request) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $kind = $request->validate([
            'section' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(XkarAccess::SECTIONS))],
        ])['section'] ?? null;
        $query = XkarWorkflow::entries()->where('published', true);
        if ($kind !== null) {
            $query->where('kind', $kind);
        }
        $entries = $query->orderBy('kind')->orderBy('title')->orderBy('id')->paginate(15)->withQueryString();
        $reports = $entries->getCollection()->mapWithKeys(fn ($entry) => [
            $entry->id => XkarPublishingChecks::inspect($entry),
        ]);

        return response()->view('xkar-cms.content-health', compact('entries', 'reports', 'kind'))
            ->header('Cache-Control', 'private, no-store');
    })->name('xkar.editorial.health');

    Route::get('{kind}/{id}/checks', function (Request $request, string $kind, int $id) use ($editableEntry) {
        $entry = $editableEntry($request, $kind, $id);
        $warnings = XkarPublishingChecks::inspect($entry);
        $path = XkarPublishing::path($entry);

        return view('xkar-cms.publishing-checks', compact('entry', 'warnings', 'path'));
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.editorial.checks');

    Route::post('{kind}/recover', function (Request $request, string $kind) {
        abort_if(XkarAccess::level($request->user()->id, $kind) === 0, 403);
        $data = $request->validate(['body' => 'nullable|string|max:30000']);

        return response()->json(['body' => XkarRichText::clean($data['body'] ?? '')])
            ->header('Cache-Control', 'private, no-store');
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->name('xkar.editorial.recover');

    Route::post('{kind}/{id}/request-changes', function (Request $request, string $kind, int $id) {
        $actor = $request->user();
        abort_if(XkarAccess::level($actor->id, $kind) < 2, 403);
        $data = $request->validate(['review_note' => 'required|string|max:2000']);
        DB::transaction(function () use ($kind, $id, $actor, $data) {
            $query = XkarWorkflow::entries()->where('kind', $kind)->where('id', $id);
            $entry = (clone $query)->lockForUpdate()->first();
            abort_unless($entry, 404);
            if ($entry->published || !in_array($entry->review_state, ['in_review', 'ready'], true)) {
                throw ValidationException::withMessages(['review_note' => 'Only drafts submitted for review can be returned.']);
            }
            if ($entry->scheduled_at !== null) {
                XkarEditorialActivity::record($entry, 'schedule_cancelled', $actor, 'Changes requested.');
            }
            $query->update([
                'review_state' => 'changes_requested', 'scheduled_at' => null, 'scheduled_by' => null,
                'schedule_error' => null, 'updated_at' => now(),
            ]);
            XkarEditorialActivity::record($entry, 'changes_requested', $actor, $data['review_note']);
        }, 3);

        return redirect(url("admin/$kind/$id"))->with('saved', 'Changes requested.');
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.editorial.changes');
});

require __DIR__.'/xkar-cms-live-updates.php';

require __DIR__.'/xkar-content-list.php';
