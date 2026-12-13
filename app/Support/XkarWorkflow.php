<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class XkarWorkflow
{
    public const STATUSES = [
        'draft' => 'Draft', 'review' => 'In review', 'changes' => 'Changes requested',
        'ready' => 'Ready to publish', 'scheduled' => 'Scheduled', 'published' => 'Published',
    ];

    public static function status(object $entry): string
    {
        return match (true) {
            (bool) $entry->published => 'published',
            !empty($entry->scheduled_at) => 'scheduled',
            default => match ($entry->review_state ?? 'draft') {
                'in_review' => 'review',
                'changes_requested' => 'changes',
                'ready' => 'ready',
                default => 'draft',
            },
        };
    }

    public static function filterStatus(Builder $query, string $status): Builder
    {
        if ($status === 'published') {
            return $query->where('published', true);
        }

        $query->where('published', false);
        if ($status === 'scheduled') {
            return $query->whereNotNull('scheduled_at');
        }

        return $query->whereNull('scheduled_at')->where('review_state', match ($status) {
            'review' => 'in_review',
            'changes' => 'changes_requested',
            default => $status,
        });
    }

    public static function entries(): Builder
    {
        return DB::table('xkar_cms_entries')->whereNull('deleted_at');
    }

    public static function revision(object $entry, string $editor): void
    {
        DB::table('xkar_cms_revisions')->insert([
            'entry_id' => $entry->id,
            'editor' => $editor,
            'snapshot' => json_encode($entry, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    public static function publishDue(): int
    {
        $count = 0;
        $due = self::entries()->where('published', false)->where('scheduled_at', '<=', now());
        foreach ($due->lazyById(100) as $candidate) {
            $count += DB::transaction(function () use ($candidate, $due) {
                $entry = (clone $due)->where('id', $candidate->id)->lockForUpdate()->first();
                if (!$entry) {
                    return 0;
                }
                if (!$entry->scheduled_by || XkarAccess::level($entry->scheduled_by, $entry->kind) < 3) {
                    $reason = 'The scheduling user no longer has publishing permission.';
                    XkarEditorialActivity::record($entry, 'schedule_cancelled', null, $reason);
                    self::entries()->where('id', $entry->id)->update([
                        'scheduled_at' => null, 'scheduled_by' => null, 'schedule_error' => $reason,
                    ]);
                    return 0;
                }
                if ($entry->kind === 'pages' && XkarPublishing::path($entry) === null) {
                    $reason = 'The parent page is not published.';
                    if ($entry->schedule_error !== $reason) {
                        XkarEditorialActivity::record($entry, 'schedule_blocked', null, $reason);
                        self::entries()->where('id', $entry->id)->update(['schedule_error' => $reason]);
                    }
                    return 0;
                }

                $editor = DB::table('users')->where('id', $entry->scheduled_by)->value('name');
                self::revision($entry, $editor ?? 'Scheduler');
                self::entries()->where('id', $entry->id)->update([
                    'published' => true,
                    'published_at' => $entry->scheduled_at,
                    'review_state' => 'draft',
                    'scheduled_at' => null,
                    'scheduled_by' => null,
                    'schedule_error' => null,
                    'updated_at' => now(),
                ]);
                XkarEditorialActivity::record($entry, 'published', null, $editor ? 'Scheduled by '.$editor : null);
                return 1;
            }, 3);
        }

        return $count;
    }
}
