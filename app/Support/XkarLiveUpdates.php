<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class XkarLiveUpdates
{
    public const FIELDS = [
        'title' => 'Title', 'summary' => 'Summary', 'body' => 'Content',
        'seo_title' => 'SEO title', 'seo_description' => 'SEO description',
    ];

    public const STATES = [
        'draft' => 'Draft', 'in_review' => 'In review', 'changes_requested' => 'Changes requested',
        'ready' => 'Approved', 'scheduled' => 'Scheduled', 'applied' => 'Applied',
        'discarded' => 'Discarded', 'rolled_back' => 'Rolled back',
    ];

    public static function proposals(): Builder
    {
        return DB::table('xkar_cms_live_updates');
    }

    public static function content(object $entry): array
    {
        return array_replace(array_fill_keys(array_keys(self::FIELDS), null), array_intersect_key((array) $entry, self::FIELDS));
    }

    public static function version(object $entry): string
    {
        return hash('sha256', json_encode(
            self::content($entry) + ['body_format' => $entry->body_format, 'slug' => $entry->slug, 'parent_id' => $entry->parent_id],
            JSON_THROW_ON_ERROR,
        ));
    }

    public static function problem(?object $entry, object $proposal): ?string
    {
        if (!$entry || !$entry->published || XkarPublishing::path($entry) === null) {
            return 'The original entry is no longer publicly available.';
        }

        return self::version($entry) === $proposal->base_version
            ? null : 'The live entry changed after this draft was started. Discard this proposal and start from the current version.';
    }

    public static function apply(object $entry, object $proposal, ?User $actor): void
    {
        $changes = json_decode($proposal->content, true, flags: JSON_THROW_ON_ERROR);
        self::write($entry, $changes, $actor, 'live_update_applied');
        self::proposals()->where('id', $proposal->id)->update([
            'state' => 'applied', 'previous_content' => json_encode(self::content($entry), JSON_THROW_ON_ERROR),
            'applied_version' => self::version((object) ($changes + (array) $entry)),
            'scheduled_at' => null, 'scheduled_by' => null, 'updated_at' => now(),
        ]);
    }

    public static function rollback(object $entry, object $proposal, User $actor): void
    {
        if (!$entry->published || self::version($entry) !== $proposal->applied_version
            || self::proposals()->where('entry_id', $entry->id)->where('id', '>', $proposal->id)->where('state', 'applied')->exists()) {
            throw ValidationException::withMessages(['proposal' => 'The live version has changed since this update was applied.']);
        }

        self::write($entry, json_decode($proposal->previous_content, true, flags: JSON_THROW_ON_ERROR), $actor, 'live_update_rolled_back');
        self::proposals()->where('id', $proposal->id)->update(['state' => 'rolled_back', 'updated_at' => now()]);
    }

    private static function write(object $entry, array $changes, ?User $actor, string $action): void
    {
        XkarWorkflow::revision($entry, $actor?->name ?? 'Scheduler');
        XkarWorkflow::entries()->where('id', $entry->id)->update($changes + ['updated_at' => now()]);
        XkarEditorialActivity::record((object) ($changes + (array) $entry), $action, $actor);
    }

    public static function publishDue(): int
    {
        $count = 0;
        $due = self::proposals()->where('state', 'scheduled')->where('scheduled_at', '<=', now());
        foreach ($due->lazyById(100) as $candidate) {
            $count += DB::transaction(function () use ($due, $candidate) {
                $entry = XkarWorkflow::entries()->where('id', $candidate->entry_id)->lockForUpdate()->first();
                $proposal = (clone $due)->where('id', $candidate->id)->lockForUpdate()->first();
                if (!$proposal) {
                    return 0;
                }

                $problem = self::problem($entry, $proposal);
                if (!$problem && XkarAccess::level($proposal->scheduled_by, $entry->kind) < 3) {
                    $problem = 'The scheduling user no longer has publishing permission.';
                }
                if ($problem) {
                    self::proposals()->where('id', $proposal->id)->update([
                        'state' => 'ready', 'scheduled_at' => null, 'scheduled_by' => null,
                        'schedule_error' => $problem, 'updated_at' => now(),
                    ]);
                    if ($entry) {
                        XkarEditorialActivity::record($entry, 'schedule_blocked', null, $problem);
                    }

                    return 0;
                }

                self::apply($entry, $proposal, null);

                return 1;
            }, 3);
        }

        return $count;
    }
}
