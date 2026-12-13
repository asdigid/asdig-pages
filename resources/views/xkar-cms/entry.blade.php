@extends('xkar-layout')
@section('title', filled($entry->seo_title ?? null) ? $entry->seo_title : $entry->title)
@push('xkar-public-head')
    <link rel="stylesheet" href="/xkar-publishing.css">
@endpush
@section('content')
@include('xkar-cms.section-appearance-open')
    @if (!empty($preview)) <p>Admin preview</p> @endif
    <h1>{{ $entry->title }}</h1>
    @if (!empty($entry->published_at) && (!empty($entry->published) || !empty($preview)))
        @php $publishedTime = \Illuminate\Support\Carbon::parse($entry->published_at); @endphp
        <p class="xkar-entry-publication">Published <time datetime="{{ $publishedTime->toAtomString() }}">{{ $publishedTime->format('d M Y, H:i T') }}</time></p>
    @endif
    @if ($entry->summary) <p>{{ $entry->summary }}</p> @endif
    @if (!empty($entry->cover_path))
        @php $coverAlt = \Illuminate\Support\Facades\DB::table('xkar_cms_media')->where('path', $entry->cover_path)->value('alt'); @endphp
        <div class="publishing-body"><img src="{{ route('xkar.publishing.image', $entry->cover_path) }}" alt="{{ $coverAlt ?? '' }}"></div>
    @endif
    @if ($entry->kind === 'stories')
        @include('xkar-cms.story-image-gallery')
    @endif
    <div class="publishing-body">{!! \App\Support\XkarPublishing::render($entry) !!}</div>
    @if (empty($preview) && $entry->kind === 'pages' && empty($entry->parent_id) && !empty($entry->published)
        && isset(\App\Support\XkarModules::enabled()['education']) && \App\Support\XkarAdmissions::pageId() === (int) $entry->id)
        @include('xkar-cms.education.form')
    @endif
    @if (!empty($entry->id)) @include('xkar-cms.detail-extras') @endif
    @if ($entry->kind === 'stories' && filled($entry->story_tags ?? null)
        && (\Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'story_tags_visible')->value('value') ?? '1') === '1')
        @php $tags = collect(explode(',', $entry->story_tags))->map(fn ($tag) => trim($tag))->filter(fn ($tag) => $tag !== '')->unique(fn ($tag) => \Illuminate\Support\Str::lower($tag)); @endphp
        @if ($tags->isNotEmpty()) <p aria-label="Story tags">Tags: {{ $tags->implode(', ') }}</p> @endif
    @endif
</article></section>
@include('xkar-cms.story-comments')
@endsection
