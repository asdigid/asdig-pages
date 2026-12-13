<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class XkarEditorialActivity
{
    public const ACTIONS = [
        'submitted' => 'Submitted for review',
        'approved' => 'Approved',
        'changes_requested' => 'Changes requested',
        'scheduled' => 'Scheduled',
        'schedule_cancelled' => 'Schedule cancelled',
        'schedule_blocked' => 'Schedule blocked',
        'published' => 'Published',
        'unpublished' => 'Unpublished',
        'trashed' => 'Moved to Trash',
        'restored' => 'Restored as draft',
        'live_update_applied' => 'Live update applied',
        'live_update_rolled_back' => 'Live update rolled back',
    ];

    public static function record(object $entry, string $action, ?User $actor = null, ?string $note = null): void
    {
        DB::table('xkar_cms_activity')->insert([
            'entry_id' => $entry->id,
            'kind' => $entry->kind,
            'title' => $entry->title,
            'actor_id' => $actor?->id,
            'actor' => $actor?->name ?? 'Scheduler',
            'action' => $action,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    public static function version(object $entry): string
    {
        $fields = (array) $entry;
        unset($fields['schedule_error']);
        ksort($fields);

        return hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR));
    }

    public static function recordSave(object $entry, string $intent, ?object $previous, User $actor): void
    {
        if ($previous && $previous->scheduled_at !== null) {
            self::record($entry, 'schedule_cancelled', $actor, 'Content was saved.');
        }
        $published = (bool) $entry->published;
        $previouslyPublished = (bool) ($previous->published ?? false);
        $action = match (true) {
            $intent === 'review' => 'submitted',
            $intent === 'approve' => 'approved',
            $published && !$previouslyPublished => 'published',
            !$published && $previouslyPublished => 'unpublished',
            default => null,
        };
        if ($action !== null) {
            self::record($entry, $action, $actor);
        }
    }

    public static function schedulerResult(bool $success, int $count = 0): void
    {
        DB::table('xkar_cms_settings')->upsert([
            ['key' => 'publishing_scheduler_status', 'value' => json_encode([
                'at' => now()->toDateTimeString(), 'ok' => $success, 'published' => $count,
            ], JSON_THROW_ON_ERROR)],
        ], ['key'], ['value']);
    }

    public static function schedulerStatus(): array
    {
        $value = DB::table('xkar_cms_settings')->where('key', 'publishing_scheduler_status')->value('value');

        return json_decode($value ?? '{}', true) ?: [];
    }
}
