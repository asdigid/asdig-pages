<?php

use App\Support\XkarAccess;
use App\Support\XkarEditorialActivity;
use App\Support\XkarLiveUpdates;
use App\Support\XkarRichText;
use App\Support\XkarWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::middleware('auth')->prefix('admin/publishing')->group(function () {
    Route::get('my-work', function (Request $request) {
        $user = $request->user()->id;
        abort_if(XkarAccess::landing($user) === null, 403);

        $drafts = XkarWorkflow::entries()->where('published', false);
        $proposals = XkarLiveUpdates::proposals()->from('xkar_cms_live_updates as proposal')
            ->join('xkar_cms_entries as entry', 'entry.id', '=', 'proposal.entry_id')
            ->whereNull('entry.deleted_at')->where('entry.published', true);
        foreach (['entry' => $drafts, 'proposal' => $proposals] as $type => $query) {
            $query->where(function ($sections) use ($type, $user) {
                foreach (array_keys(XkarAccess::SECTIONS) as $kind) {
                    $level = XkarAccess::level($user, $kind);
                    if ($level === 0) {
                        continue;
                    }
                    $sections->orWhere(function ($section) use ($kind, $user, $level, $type) {
                        $proposal = $type === 'proposal';
                        $section->where($proposal ? 'entry.kind' : 'kind', $kind)
                            ->where(function ($work) use ($user, $level, $proposal) {
                                $work->where($proposal ? 'proposal.author_id' : 'created_by', $user);
                                if ($level >= 2) {
                                    $work->orWhereIn($proposal ? 'proposal.state' : 'review_state',
                                        $level >= 3 ? ['in_review', 'ready', 'scheduled'] : ['in_review']);
                                }
                            });
                    });
                }
            });
        }
        $changes = XkarWorkflow::filterStatus((clone $drafts)->where('created_by', $user), 'changes')
            ->latest('updated_at')->orderByDesc('id')->paginate(20, ['*'], 'changes')->withQueryString();
        $reviewWork = (clone $drafts)->where(fn ($query) => $query->where('created_by', '!=', $user)->orWhereNull('created_by'))
            ->latest('updated_at')->orderByDesc('id')->paginate(20, ['*'], 'team')->withQueryString();
        $drafts = $drafts->where('created_by', $user)->where('review_state', '!=', 'changes_requested')
            ->latest('updated_at')->orderByDesc('id')->paginate(20, ['*'], 'drafts')->withQueryString();
        $updateColumns = ['proposal.*', 'entry.kind', 'entry.title'];
        $updateChanges = (clone $proposals)->where('proposal.state', 'changes_requested')
            ->latest('proposal.updated_at')->paginate(20, $updateColumns, 'update_changes')->withQueryString();
        $proposals = $proposals->whereNotIn('proposal.state', ['changes_requested', 'discarded', 'applied', 'rolled_back'])
            ->latest('proposal.updated_at')->paginate(20, $updateColumns, 'updates')->withQueryString();

        return view('xkar-cms.my-work', compact('changes', 'drafts', 'reviewWork', 'updateChanges', 'proposals'));
    })->name('xkar.live.inbox');

    Route::get('{kind}/live', function (Request $request, string $kind) {
        abort_if(XkarAccess::level($request->user()->id, $kind) < 1, 403);
        $entries = XkarWorkflow::entries()->where('kind', $kind)->where('published', true)
            ->orderBy('title')->orderBy('id')->paginate(25);

        $latestApplied = XkarLiveUpdates::proposals()->whereIn('entry_id', $entries->pluck('id'))
            ->where('state', 'applied')->groupBy('entry_id')->selectRaw('entry_id, MAX(id) as latest_id')
            ->pluck('latest_id', 'entry_id');

        return view('xkar-cms.live-entries', compact('kind', 'entries', 'latestApplied'));
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->name('xkar.live.entries');

    Route::post('{kind}/{id}/propose', function (Request $request, string $kind, int $id) {
        $user = $request->user()->id;
        $level = XkarAccess::level($user, $kind);
        abort_if($level < 1, 403);
        $proposalId = DB::transaction(function () use ($kind, $id, $user, $level) {
            $entry = XkarWorkflow::entries()->where('kind', $kind)->where('published', true)
                ->where('id', $id)->lockForUpdate()->first();
            abort_unless($entry, 404);
            $existing = XkarLiveUpdates::proposals()->where('entry_id', $id)
                ->whereNotIn('state', ['applied', 'discarded', 'rolled_back'])->first();
            if ($existing) {
                abort_if($level < 2 && (int) $existing->author_id !== (int) $user, 409, 'An update is already in progress.');
                return $existing->id;
            }

            return XkarLiveUpdates::proposals()->insertGetId([
                'entry_id' => $id, 'author_id' => $user, 'state' => 'draft', 'base_version' => XkarLiveUpdates::version($entry),
                'content' => json_encode(XkarLiveUpdates::content($entry), JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);

        return redirect()->route('xkar.live.edit', [$kind, $proposalId]);
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.live.start');

    $access = static function (Request $request, string $kind, ?object $entry, object $proposal): int {
        abort_unless($entry && $entry->kind === $kind, 404);
        $level = XkarAccess::level($request->user()->id, $kind);
        abort_if($level === 0 || ($level < 2 && (int) $request->user()->id !== (int) $proposal->author_id), 403);

        return $level;
    };

    Route::get('{kind}/updates/{id}', function (Request $request, string $kind, int $id) use ($access) {
        $proposal = XkarLiveUpdates::proposals()->find($id);
        abort_unless($proposal, 404);
        $entry = XkarWorkflow::entries()->find($proposal->entry_id);
        $level = $access($request, $kind, $entry, $proposal);
        $content = json_decode($proposal->content, true, flags: JSON_THROW_ON_ERROR);
        $problem = XkarLiveUpdates::problem($entry, $proposal);

        return view('xkar-cms.live-update', compact('proposal', 'entry', 'content', 'level', 'problem'));
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.live.edit');

    Route::post('{kind}/updates/{id}', function (Request $request, string $kind, int $id) use ($access) {
        $input = $request->validate([
            'intent' => 'required|in:save,submit,approve,changes,apply,schedule,cancel,discard,rollback',
            'version' => 'required|integer|min:1',
        ]);
        $actor = $request->user();
        DB::transaction(function () use ($request, $kind, $id, $access, $input, $actor) {
            $query = XkarLiveUpdates::proposals()->where('id', $id);
            $entryId = (clone $query)->value('entry_id');
            $entry = $entryId ? XkarWorkflow::entries()->where('id', $entryId)->lockForUpdate()->first() : null;
            $proposal = (clone $query)->lockForUpdate()->first();
            abort_unless($proposal, 404);
            $level = $access($request, $kind, $entry, $proposal);
            abort_if((int) $proposal->version !== (int) $input['version'], 409, 'This proposal was updated. Reload it first.');
            $intent = $input['intent'];
            [$minimum, $states, $next] = match ($intent) {
                'save' => [1, ['draft', 'changes_requested'], $proposal->state],
                'submit' => [1, ['draft', 'changes_requested'], 'in_review'],
                'approve' => [2, ['in_review'], 'ready'],
                'changes' => [2, ['in_review', 'ready', 'scheduled'], 'changes_requested'],
                'apply', 'schedule' => [3, ['ready'], 'scheduled'],
                'cancel' => [3, ['scheduled'], 'ready'],
                'discard' => [1, ['draft', 'in_review', 'changes_requested', 'ready', 'scheduled'], 'discarded'],
                'rollback' => [3, ['applied'], 'rolled_back'],
            };
            abort_if($level < $minimum || ($intent === 'discard' && $level < 3 && $proposal->author_id != $actor->id), 403);
            abort_unless(in_array($proposal->state, $states, true), 409, 'This action is unavailable for the current status.');
            if (!in_array($intent, ['discard', 'cancel', 'rollback'], true) && ($problem = XkarLiveUpdates::problem($entry, $proposal))) {
                throw ValidationException::withMessages(['proposal' => $problem]);
            }

            if ($intent === 'apply') {
                XkarLiveUpdates::apply($entry, $proposal, $actor);
                return;
            }
            if ($intent === 'rollback') {
                XkarLiveUpdates::rollback($entry, $proposal, $actor);
                return;
            }

            $changes = [
                'state' => $next, 'version' => $proposal->version + 1, 'updated_at' => now(),
                'scheduled_at' => null, 'scheduled_by' => null, 'schedule_error' => null,
            ];
            $note = null;
            if (in_array($intent, ['save', 'submit'], true)) {
                $content = $request->validate([
                    'title' => 'required|string|max:160', 'summary' => 'nullable|string|max:500',
                    'body' => 'required|string|max:30000', 'seo_title' => 'nullable|string|max:160',
                    'seo_description' => 'nullable|string|max:160',
                ]) + array_fill_keys(array_keys(XkarLiveUpdates::FIELDS), null);
                if ($entry->body_format === 'rich') {
                    $content['body'] = XkarRichText::clean($content['body']);
                    if (blank(strip_tags($content['body'])) && !str_contains($content['body'], '<img ')) {
                        throw ValidationException::withMessages(['body' => 'Enter some content.']);
                    }
                    if (mb_strlen($content['body']) > 30000 || strlen($content['body']) > 65535) {
                        throw ValidationException::withMessages(['body' => 'Keep formatted content within the character limit.']);
                    }
                }
                $changes['content'] = json_encode($content, JSON_THROW_ON_ERROR);
            } elseif ($intent === 'changes') {
                $note = $request->validate(['review_note' => 'required|string|max:2000'])['review_note'];
                $changes['review_note'] = $note;
            } elseif ($intent === 'schedule') {
                $time = $request->validate(['scheduled_at' => 'required|date_format:Y-m-d\TH:i'])['scheduled_at'];
                $at = Carbon::createFromFormat('!Y-m-d\TH:i', $time, config('app.timezone'));
                if ($at->lte(now())) {
                    throw ValidationException::withMessages(['scheduled_at' => 'Choose a future time.']);
                }
                $changes['scheduled_at'] = $at;
                $changes['scheduled_by'] = $actor->id;
                $note = $at->toDateTimeString();
            }
            $query->update($changes);

            $action = match ($intent) {
                'submit' => 'submitted', 'approve' => 'approved', 'changes' => 'changes_requested',
                'schedule' => 'scheduled', 'cancel' => 'schedule_cancelled', default => null,
            };
            if ($action) {
                XkarEditorialActivity::record($entry, $action, $actor, 'Live update #'.$id.($note ? ' · '.$note : ''));
            }
        }, 3);

        return redirect()->route('xkar.live.edit', [$kind, $id])->with('saved', 'Live update saved.');
    })->whereIn('kind', array_keys(XkarAccess::SECTIONS))->whereNumber('id')->name('xkar.live.action');
});
