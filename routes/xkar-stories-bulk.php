<?php

use App\Support\XkarEditorialActivity;
use App\Support\XkarPublishing;
use App\Support\XkarWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Included by the CMS routes to reuse their administrator authorization.
Route::post('/admin/stories/bulk', function (Request $request) use ($authorize, $entryQuery) {
    $authorize($request);
    $data = $request->validate([
        'stories' => 'required|array|min:1|max:50',
        'stories.*' => 'required|integer|min:1|distinct',
        'action' => 'required|in:publish,draft,feature,unfeature',
    ]);

    [$column, $value] = match ($data['action']) {
        'publish' => ['published', true],
        'draft' => ['published', false],
        'feature' => ['featured', true],
        'unfeature' => ['featured', false],
    };

    $count = DB::transaction(function () use ($entryQuery, $request, $data, $column, $value) {
        $query = $entryQuery('stories');
        $stories = (clone $query)->whereIn('id', $data['stories'])->orderBy('id')->lockForUpdate()->get();
        if ($stories->count() !== count($data['stories'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'stories' => 'Some selected stories are no longer available. Refresh the list and try again.',
            ]);
        }

        $count = 0;
        $now = now();
        foreach ($stories as $story) {
            if ($column === 'published' && $value && $story->review_state === 'changes_requested') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'stories' => 'Submit revised drafts for review before publishing them.',
                ]);
            }
            if ((bool) $story->{$column} === $value && ($column !== 'published' || $story->scheduled_at === null)) {
                continue;
            }
            $changes = [$column => $value, 'updated_at' => $now];
            if ($column === 'published' && $value &&
                property_exists($story, 'published_at') && empty($story->published_at)) {
                $changes['published_at'] = $now;
            }
            XkarWorkflow::revision($story, $request->user()->name);
            if ($column === 'published') {
                $changes['scheduled_at'] = $changes['scheduled_by'] = $changes['schedule_error'] = null;
                $changes['review_state'] = 'draft';
                XkarPublishing::preservePaths($story, (object) ($changes + (array) $story));
                XkarEditorialActivity::recordSave((object) ($changes + (array) $story), 'save', $story, $request->user());
            }
            (clone $query)->where('id', $story->id)->update($changes);
            $count++;
        }
        return $count;
    }, 3);

    $message = match ($count) {
        0 => 'The selected stories already have that status.',
        1 => '1 story updated.',
        default => $count.' stories updated.',
    };
    if ($request->expectsJson()) {
        return response()->json(['message' => $message]);
    }
    return redirect()->to(url('admin/stories'))->with('saved', $message);
})->middleware('auth')->name('xkar.admin.stories.bulk');
