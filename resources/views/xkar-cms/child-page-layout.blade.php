@php
    $layoutHero = $layoutHero ?? false;
    $layoutSettings = json_decode($layoutParent->section_appearance ?? '{}', true) ?? [];
    $layoutMode = $layoutSettings['child_layout'] ?? ($layoutHero ? 'slider' : 'cards');
    $layoutAutoplay = $layoutMode === 'slider' && match ($layoutSettings['child_autoplay'] ?? 'default') {
        'on' => true,
        'off' => false,
        default => $layoutHero,
    };
    $layoutEntries = $layoutEntries ?? \Illuminate\Support\Facades\DB::table('xkar_cms_entries')
        ->where('kind', 'pages')->where('parent_id', $layoutParent->id)->where('published', true)
        ->orderBy('display_order')->orderBy('id')->get();
@endphp
@if ($layoutEntries->isNotEmpty())
    @once
        @push('xkar-public-head')
            <link rel="stylesheet" href="/xkar-child-page-layout.css?v=hero-desktop-2">
            <script src="/xkar-child-page-layout.js?v=hero-swipe-seam-7" defer></script>
        @endpush
    @endonce
    <div class="xkar-child-layout xkar-child-layout--{{ $layoutMode }}" data-xkar-child-layout
        @if ($layoutAutoplay) data-autoplay @endif>
        <div class="xkar-child-track" data-child-track aria-label="Child pages" @if ($layoutMode !== 'cards') tabindex="0" @endif>
            @foreach ($layoutEntries as $child)
                @php($childUrl = route('xkar.pages.child', [$layoutParent->slug, $child->slug]))
                <article class="xkar-child-item">
                    @if (!empty($child->cover_path))
                        <img src="{{ route('xkar.publishing.image', $child->cover_path) }}" alt="" @if (!$layoutHero || !$loop->first) loading="lazy" @endif>
                    @endif
                    @if ($layoutHero && $layoutMode === 'slider')
                        <h1>{{ $child->title }}</h1>
                    @else
                        <h3>{{ $child->title }}</h3>
                    @endif
                    @if (filled($child->summary)) <p>{{ $child->summary }}</p> @endif
                    <a class="text-link" href="{{ $childUrl }}" aria-label="Read more about {{ $child->title }}">Read more →</a>
                </article>
            @endforeach
        </div>
        @if ($layoutMode !== 'cards' && $layoutEntries->count() > 1)
            <div class="xkar-child-controls" data-child-controls hidden>
                <button type="button" data-child-prev aria-label="Previous item">←</button>
                <button type="button" data-child-next aria-label="Next item">→</button>
                @if ($layoutAutoplay)
                    <button type="button" data-child-play>Pause</button>
                @endif
            </div>
        @endif
    </div>
@endif
