@php
    $cardLimit = $cmsLimit ?? 12;
    $query = \Illuminate\Support\Facades\DB::table('xkar_cms_entries')
        ->where('kind', $cmsKind)->where('published', true)->latest('created_at')->orderByDesc('id');
    $homepageFeatured = collect();
    if ($cmsKind === 'stories') {
        $storedLimit = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')
            ->where('key', 'featured_story_limit')->value('value');
        $featuredLimit = max(0, min($cardLimit, 3, (int) ($storedLimit ?? 1)));
        if ($featuredLimit > 0) {
            $homepageFeatured = (clone $query)->where('featured', true)->limit($featuredLimit)->get();
        }
    }
    $featuredStoryIds = $homepageFeatured->pluck('id');
    $items = $homepageFeatured->concat($query->whereNotIn('id', $featuredStoryIds)
        ->limit($cardLimit - $homepageFeatured->count())->get());
@endphp
<div class="grid">
    @forelse ($items as $item)
        <article class="xkar-clickable-card">
            @include('xkar-cms.thumbnail', ['thumbnailEntry' => $item])
            @if ($cmsKind === 'stories' && $featuredStoryIds->contains($item->id))
                <p class="category">Featured</p>
            @endif
            <h3>{{ $item->title }}</h3>
            @if ($item->summary)<p>{{ $item->summary }}</p>@endif
            <a class="xkar-card-link" href="{{ url($cmsKind.'/'.$item->slug) }}" aria-label="Read more about {{ $item->title }}">Read more <span aria-hidden="true">→</span></a>
        </article>
    @empty
        <p>No published {{ $cmsKind === 'portfolio' ? 'projects' : 'stories' }} yet.</p>
    @endforelse
</div>
