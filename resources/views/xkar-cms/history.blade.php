@extends('xkar-cms.workspace')
@section('title', 'Revision History')
@section('content')
<h1>Revisions for {{ $entry->title }}</h1>
@include('xkar-cms.page-description', ['description' => 'Compare saved revisions or copy an earlier version into a new draft.'])
<p><a href="{{ url('admin/'.$entry->kind.'/'.$entry->id) }}">Back to editor</a></p>
@include('xkar-cms.workflow-feedback')
@if ($versions->isNotEmpty())
    <form class="contact-form" method="get" action="{{ route('xkar.publishing.compare', $entry->id) }}">
        <label for="revision-from">Compare version</label>
        <select name="from" id="revision-from" required>
            @foreach ($versions as $version)
                <option value="{{ $version->id }}">{{ $version->created_at }} · {{ $version->editor }} · #{{ $version->id }}</option>
            @endforeach
        </select>
        <label for="revision-to">With version</label>
        <select name="to" id="revision-to" required>
            <option value="0">Current content</option>
            @foreach ($versions as $version)
                <option value="{{ $version->id }}">{{ $version->created_at }} · {{ $version->editor }} · #{{ $version->id }}</option>
            @endforeach
        </select>
        <button type="submit">Compare</button>
    </form>
@endif
@forelse ($revisions as $revision)
    @php $snapshot = json_decode($revision->snapshot, true); @endphp
    <details class="card">
        <summary>{{ $snapshot['title'] }} · replaced {{ $revision->created_at }} by {{ $revision->editor }}</summary>
        <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $snapshot['body'] }}</p>
        <form method="post" action="{{ route('xkar.publishing.restore', $revision->id) }}">
            @csrf
            <button class="button">Copy to new draft</button>
        </form>
    </details>
@empty
    <p>No earlier saved versions yet.</p>
@endforelse
@if ($revisions->previousPageUrl()) <a href="{{ $revisions->previousPageUrl() }}">Previous</a> @endif
@if ($revisions->nextPageUrl()) <a href="{{ $revisions->nextPageUrl() }}">Next</a> @endif
@endsection
