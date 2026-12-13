@extends('xkar-cms.workspace')
@section('title', 'Live Content')
@section('content')
<h1>Live {{ strtolower(\App\Support\XkarAccess::SECTIONS[$kind]) }}</h1>
@include('xkar-cms.page-description', ['description' => 'Choose a published entry to propose an update.'])
<p><a href="{{ route('xkar.live.inbox') }}">My Work</a></p>
@forelse ($entries as $entry)
    <article class="card">
        <h2>{{ $entry->title }}</h2>
        <form method="post" action="{{ route('xkar.live.start', [$kind, $entry->id]) }}">
            @csrf
            <button type="submit">Draft an update</button>
        </form>
        @if (isset($latestApplied[$entry->id]))
            <a href="{{ route('xkar.live.edit', [$kind, $latestApplied[$entry->id]]) }}">Latest applied update</a>
        @endif
    </article>
@empty
    <p>No live entries in this section.</p>
@endforelse
@include('xkar-cms.workflow-pagination', ['items' => $entries])
@endsection
