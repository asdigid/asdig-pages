@if ($entry)
    <section class="card" aria-labelledby="editorial-review-title">
        <h2 id="editorial-review-title">Review history</h2>
        @if ($entry->review_state === 'changes_requested')
            <p role="status">Changes requested. Update the draft and submit it for review again.</p>
        @endif
        @forelse ($editorialEvents as $event)
            <p>
                <strong>{{ \App\Support\XkarEditorialActivity::ACTIONS[$event->action] }}</strong>
                · {{ $event->actor }} · {{ $event->created_at }}
            </p>
            @if ($event->note)
                <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $event->note }}</p>
            @endif
        @empty
            <p>No activity recorded for this entry yet.</p>
        @endforelse
        @if (!$entry->published && in_array($entry->review_state, ['in_review', 'ready'], true)
            && \App\Support\XkarAccess::level(auth()->id(), $kind) >= 2)
            <form class="contact-form" method="post" action="{{ route('xkar.editorial.changes', [$kind, $entry->id]) }}">
                @csrf
                <label for="review-note">What should the author change?</label>
                <textarea id="review-note" name="review_note" maxlength="2000" rows="3" required>{{ old('review_note') }}</textarea>
                <button type="submit">Request changes</button>
            </form>
        @endif
    </section>
@endif
