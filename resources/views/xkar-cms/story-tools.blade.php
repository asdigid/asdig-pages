@extends('xkar-cms.workspace')
@section('title', $storyTool === 'tags' ? 'Story Tags' : 'Story Comments')
@section('content')
<h1>Stories</h1>
@include('xkar-cms.page-description', ['description' => 'Write and publish stories, news, and announcements.'])
@include('xkar-cms.content-tabs', ['contentSection' => 'stories'])
<h2>{{ $storyTool === 'tags' ? 'Story Tags' : 'Story Comments' }}</h2>
@include('xkar-cms.page-description', ['description' => $storyTool === 'tags'
    ? 'Browse tagged stories and open them to update their tags.'
    : 'Approve or reject comments submitted on stories.'])
    @if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
    @if ($storyTool === 'tags')

        @forelse ($taggedStories as $story)
            <article>
                <h3><a href="{{ url('admin/stories/'.$story->id) }}">{{ $story->title }}</a></h3>
                <p>{{ $story->story_tags }}</p>
            </article>
        @empty
            <p>No stories have tags yet.</p>
        @endforelse
        {{ $taggedStories->links() }}
    @else

        @include('xkar-cms.discussion-settings', ['moderationOnly' => true])
    @endif
@endsection
