@if ($entry)
    <p><strong>Publishing status</strong> {{ \App\Support\XkarWorkflow::STATUSES[\App\Support\XkarWorkflow::status($entry)] }}</p>
    <p><a href="{{ route('xkar.editorial.checks', [$kind, $entry->id]) }}">Publishing checks and SEO preview</a></p>
    @if ($entry->schedule_error)
        <p role="status">{{ $entry->schedule_error }}</p>
    @endif
@endif
@if ($entry && \App\Support\XkarAccess::level(auth()->id(), $kind) >= 3)
    <section class="card" aria-labelledby="entry-workflow">
        <h2 id="entry-workflow">Publishing</h2>
        @if (!$entry->published && $entry->review_state !== 'changes_requested')
            <form class="contact-form" method="post" action="{{ route('xkar.workflow.schedule', [$kind, $entry->id]) }}">
                @csrf
                <label for="scheduled-at">Schedule saved draft ({{ config('app.timezone') }})</label>
                <input id="scheduled-at" name="scheduled_at" type="datetime-local" required
                    value="{{ old('scheduled_at', $entry->scheduled_at ? \Illuminate\Support\Carbon::parse($entry->scheduled_at)->format('Y-m-d\TH:i') : '') }}">
                <p>Saving content changes cancels its current schedule.</p>
                <button type="submit">{{ $entry->scheduled_at ? 'Reschedule' : 'Schedule publication' }}</button>
            </form>
            @if ($entry->scheduled_at)
                <form method="post" action="{{ route('xkar.workflow.unschedule', [$kind, $entry->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit">Cancel schedule</button>
                </form>
            @endif
        @endif
        <details>
            <summary>Move to Trash</summary>
            <p>This removes the entry from the website and cancels any scheduled publication. You can restore it as a draft.</p>
            <form method="post" action="{{ route('xkar.workflow.discard', [$kind, $entry->id]) }}">
                @csrf
                <button type="submit">Confirm move to Trash</button>
            </form>
        </details>
    </section>
@endif
