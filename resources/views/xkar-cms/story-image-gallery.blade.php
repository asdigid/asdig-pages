@php $storyImages = \App\Support\XkarStoryImages::forDisplay($entry->story_images ?? null); @endphp
@if ($storyImages !== [])
    @once
        @push('xkar-public-head')
            <link rel="stylesheet" href="{{ asset('xkar-story-images.css') }}?v=1">
            <script src="{{ asset('xkar-story-images.js') }}?v=1" defer></script>
        @endpush
    @endonce
    @if (count($storyImages) === 1)
        @include('xkar-cms.story-image-figure', ['image' => $storyImages[0]])
    @else
        <div class="xkar-story-gallery" data-story-gallery role="region" aria-label="Story image carousel">
            <div class="xkar-story-gallery-track" data-gallery-track tabindex="0" aria-label="Images">
                @foreach ($storyImages as $image)
                    @include('xkar-cms.story-image-figure', ['image' => $image])
                @endforeach
            </div>
            <div class="xkar-story-gallery-controls" data-gallery-controls hidden>
                <button type="button" data-gallery-step="-1" aria-label="Previous image">←</button>
                <span data-gallery-position aria-live="polite"></span>
                <button type="button" data-gallery-step="1" aria-label="Next image">→</button>
            </div>
        </div>
    @endif
@endif
