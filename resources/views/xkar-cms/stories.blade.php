@extends('xkar-layout')
@section('title', 'Stories')
@push('xkar-public-head')
    <link rel="stylesheet" href="/xkar-featured-stories.css?v=2">
@endpush
@section('content')
<section><div class="wrap">
    <h1>Stories</h1>
    <div class="grid xkar-stories-grid">
    @forelse ($entries as $entry)
        <article @if (!empty($entry->featured)) class="xkar-story-featured" @endif>
            @include('xkar-cms.thumbnail', ['thumbnailEntry' => $entry])
            @if (!empty($entry->featured))
                <span class="xkar-featured-label">Featured story</span>
            @endif
            <h2>{{ $entry->title }}</h2><p>{{ $entry->summary }}</p>
            <a class="xkar-story-read-more" href="{{ url('stories/'.$entry->slug) }}" aria-label="Read more about {{ $entry->title }}">Read more <span aria-hidden="true">→</span></a>
        </article>
    @empty
        <p>No published stories yet.</p>
    @endforelse
    </div>
    {{ $entries->links() }}
</div></section>
@endsection
