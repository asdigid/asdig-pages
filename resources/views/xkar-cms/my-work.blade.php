@extends('xkar-cms.workspace')
@section('title', 'My Work')
@section('content')
<h1>My Work</h1>
@include('xkar-cms.page-description', ['description' => 'Find your drafts, review requests, and updates to published content.'])
<nav class="xkar-menu-tabs" aria-label="Propose an update">
    @foreach (\App\Support\XkarAccess::SECTIONS as $kind => $label)
        @if (\App\Support\XkarAccess::level(auth()->id(), $kind) > 0)
            <a href="{{ route('xkar.live.entries', $kind) }}">Live {{ strtolower($label) }}</a>
        @endif
    @endforeach
</nav>

<section class="card">
    <h2>Changes requested</h2>
    @if ($changes->isEmpty() && $updateChanges->isEmpty())
        <p>No items on this page need changes.</p>
    @else
        <ul>
            @foreach ($changes as $draft)
                <li><a href="{{ url("admin/$draft->kind/$draft->id") }}">{{ $draft->title }}</a> · Changes requested</li>
            @endforeach
            @foreach ($updateChanges as $proposal)
                <li><a href="{{ route('xkar.live.edit', [$proposal->kind, $proposal->id]) }}">{{ $proposal->title }}</a> · Update to published content</li>
            @endforeach
        </ul>
    @endif
    @include('xkar-cms.workflow-pagination', ['items' => $changes])
    @include('xkar-cms.workflow-pagination', ['items' => $updateChanges])
</section>
@foreach ([
    ['My drafts', $drafts, 'You have no other drafts.'],
    ['Team reviews and upcoming publications', $reviewWork, ''],
] as [$heading, $items, $empty])
    @if ($items->total() || $empty !== '')
        <section class="card">
            <h2>{{ $heading }}</h2>
            <ul>
                @forelse ($items as $draft)
                    <li><a href="{{ url("admin/$draft->kind/$draft->id") }}">{{ $draft->title }}</a>
                        · {{ \App\Support\XkarWorkflow::STATUSES[\App\Support\XkarWorkflow::status($draft)] }}</li>
                @empty
                    <li>{{ $empty }}</li>
                @endforelse
            </ul>
            @include('xkar-cms.workflow-pagination')
        </section>
    @endif
@endforeach
<section class="card">
    <h2>Updates to published content</h2>
    <ul>
        @forelse ($proposals as $proposal)
            <li><a href="{{ route('xkar.live.edit', [$proposal->kind, $proposal->id]) }}">{{ $proposal->title }}</a>
                · {{ \App\Support\XkarLiveUpdates::STATES[$proposal->state] }}
                @if ($proposal->schedule_error) · {{ $proposal->schedule_error }} @endif</li>
        @empty
            <li>No live updates in your inbox.</li>
        @endforelse
    </ul>
    @include('xkar-cms.workflow-pagination', ['items' => $proposals])
</section>
@endsection
