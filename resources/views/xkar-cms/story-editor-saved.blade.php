@if ($kind === 'stories' && $entry)
    <div class="xkar-story-saved-links" data-story-saved-links>
        <a href="{{ url("admin/stories/$entry->id/preview") }}" target="_blank" rel="noopener">Preview saved version</a>
        @if ($entry->published)
            <a href="{{ url("stories/$entry->slug") }}" target="_blank" rel="noopener">View published story</a>
        @endif
    </div>
@endif
