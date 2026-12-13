<?php

use App\Support\XkarEditorialActivity;
use App\Support\XkarPublishing;
use App\Support\XkarWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

$updateBulkPublication = function (Request $request) use ($authorize, $entryQuery) {
    $authorize($request);

    $portfolio = $request->routeIs('xkar.admin.portfolio.bulk');
    $kind = $portfolio ? 'portfolio' : 'pages';
    $plural = $portfolio ? 'projects' : 'pages';
    $singular = $portfolio ? 'project' : 'page';
    $max = $portfolio ? 50 : 500;
    $data = $request->validate([
        $plural => 'required|array|min:1|max:'.$max,
        $plural.'.*' => 'required|integer|min:1|distinct',
        'action' => 'required|in:publish,draft',
    ]);

    $ids = $data[$plural];
    $published = $data['action'] === 'publish';

    $count = DB::transaction(function () use ($entryQuery, $request, $kind, $plural, $ids, $published) {
        $query = $entryQuery($kind);
        $entries = (clone $query)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        if ($entries->count() !== count($ids)) {
            throw ValidationException::withMessages([
                $plural => "Some selected {$plural} are no longer available. Refresh the list and try again.",
            ]);
        }

        $count = 0;
        $now = now();
        foreach ($entries as $entry) {
            if ($published && $entry->review_state === 'changes_requested') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $plural => 'Submit revised drafts for review before publishing them.',
                ]);
            }
            if ((bool) $entry->published === $published && $entry->scheduled_at === null) {
                continue;
            }
            $changes = ['published' => $published, 'updated_at' => $now];
            if ($kind === 'pages' && $published &&
                property_exists($entry, 'published_at') && empty($entry->published_at)) {
                $changes['published_at'] = $now;
            }
            XkarWorkflow::revision($entry, $request->user()->name);
            $changes['scheduled_at'] = $changes['scheduled_by'] = $changes['schedule_error'] = null;
            $changes['review_state'] = 'draft';
            XkarPublishing::preservePaths($entry, (object) ($changes + (array) $entry));
            XkarEditorialActivity::recordSave((object) ($changes + (array) $entry), 'save', $entry, $request->user());
            (clone $query)->where('id', $entry->id)->update($changes);
            $count++;
        }
        return $count;
    }, 3);

    $message = match ($count) {
        0 => "The selected {$plural} already have that status.",
        1 => "1 {$singular} updated.",
        default => "{$count} {$plural} updated.",
    };
    if ($request->expectsJson()) {
        return response()->json(['message' => $message]);
    }
    return redirect()->to(url('admin/'.$kind))->with('saved', $message);
};

Route::post('/admin/pages/bulk', $updateBulkPublication)->middleware('auth')->name('xkar.admin.pages.bulk');
Route::post('/admin/portfolio/bulk', $updateBulkPublication)->middleware('auth')->name('xkar.admin.portfolio.bulk');
