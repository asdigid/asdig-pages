@if ($entry->kind === 'stories' && empty($preview) && !empty($entry->id)
    && \Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'story_comments_enabled')->value('value') === '1')
    @php
        $publicComments = \Illuminate\Support\Facades\DB::table('xkar_story_comments')
            ->where('entry_id', $entry->id)->where('status', 'approved')
            ->orderByDesc('id')->paginate(20, ['id', 'name', 'body'], 'comments');
    @endphp
    <section id="story-comments" class="wrap">
        <h2>Comments</h2>
        @forelse ($publicComments as $comment)
            <article>
                <strong>{{ $comment->name }}</strong>
                <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $comment->body }}</p>
            </article>
        @empty
            <p>No comments yet.</p>
        @endforelse
        {{ $publicComments->fragment('story-comments')->links() }}
        @if (session('story_comment_sent')) <p role="status">{{ session('story_comment_sent') }}</p> @endif
        <form class="contact-form" method="post" action="{{ route('xkar.story.comment', $entry->slug) }}">
            @csrf
            <h3>Leave a comment</h3>
            <p>Comments appear after approval.</p>
            <label for="story-comment-name">Name</label>
            <input id="story-comment-name" name="name" maxlength="80" required value="{{ is_string(old('name')) ? old('name') : '' }}">
            @error('name', 'storyComment') <p role="alert">{{ $message }}</p> @enderror
            <label for="story-comment-body">Comment</label>
            <textarea id="story-comment-body" name="body" rows="4" maxlength="3000" required>{{ is_string(old('body')) ? old('body') : '' }}</textarea>
            @error('body', 'storyComment') <p role="alert">{{ $message }}</p> @enderror
            <button class="button" type="submit">Submit comment</button>
        </form>
    </section>
@endif
