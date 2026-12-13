@php
    $discussionOptions = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')
        ->whereIn('key', ['story_tags_visible', 'story_comments_enabled'])->pluck('value', 'key');
    $moderationQueue = \Illuminate\Support\Facades\DB::table('xkar_story_comments as comment')
        ->join('xkar_cms_entries as story', 'story.id', '=', 'comment.entry_id')
        ->orderByRaw("CASE WHEN comment.status = 'pending' THEN 0 ELSE 1 END")
        ->orderByDesc('comment.id')->paginate(15, ['comment.*', 'story.title'], 'comment_queue');
@endphp
<section id="story-discussion">
    @unless (!empty($moderationOnly))
    <h2>Story discussion</h2>
    <form method="post" action="{{ route('xkar.story.discussion.settings') }}">
        @csrf
        <p><label><input type="checkbox" name="story_tags_visible" value="1" @checked($discussionOptions->get('story_tags_visible', '1') === '1')> Show story tags</label></p>
        <p><label><input type="checkbox" name="story_comments_enabled" value="1" @checked($discussionOptions->get('story_comments_enabled', '0') === '1')> Enable story comments</label></p>
        <p>Visitors can comment on published stories. New comments need approval.</p>
        <button type="submit">Save discussion settings</button>
    </form>
    @endunless
    <h3>Moderate comments</h3>
    @forelse ($moderationQueue as $comment)
        <article>
            <strong>{{ $comment->title }}</strong>
            <p>{{ $comment->name }} · {{ ucfirst($comment->status) }}</p>
            <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $comment->body }}</p>
            <form method="post" action="{{ route('xkar.story.comment.moderate', $comment->id) }}">
                @csrf
                @if (!empty($moderationOnly)) <input type="hidden" name="from_story_tools" value="1"> @endif
                @if ($comment->status !== 'approved') <button name="status" value="approved">Approve</button> @endif
                @if ($comment->status !== 'rejected') <button name="status" value="rejected">Reject</button> @endif
            </form>
        </article>
    @empty
        <p>No comments yet.</p>
    @endforelse
    {{ $moderationQueue->fragment('story-discussion')->links() }}
</section>
