@extends('xkar-cms.workspace')
@section('title', 'Publishing Queue')
@section('content')
@include('xkar-cms.content-workflow-header', ['workflowTitle' => 'Publishing Queue'])
@include('xkar-cms.page-description', ['description' => 'Track content in review, scheduled releases, and recent publications.'])
<nav class="xkar-menu-tabs" aria-label="Publishing status">
    @foreach (['review' => 'In review', 'scheduled' => 'Scheduled', 'recent' => 'Recently published'] as $key => $label)
        <a href="{{ route('xkar.workflow.queue', ['tab' => $key, 'section' => $section]) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@include('xkar-cms.workflow-feedback')
@if (\App\Support\XkarAccess::context(auth()->id())['admin'])
    <p><a href="{{ route('xkar.editorial.activity') }}">Publishing Activity &amp; Scheduler Health</a></p>
@endif
<div class="card" style="overflow-x:auto">
    <table>
        <thead><tr><th scope="col">Title</th><th scope="col">Section</th><th scope="col">Status</th><th scope="col">Date</th></tr></thead>
        <tbody>
        @forelse ($entries as $entry)
            @php
                $date = match ($tab) {
                    'scheduled' => $entry->scheduled_at,
                    'recent' => $entry->published_at ?? $entry->updated_at,
                    default => $entry->updated_at,
                };
                $status = \App\Support\XkarWorkflow::STATUSES[\App\Support\XkarWorkflow::status($entry)];
            @endphp
            <tr>
                <td><a href="{{ url("admin/$entry->kind/$entry->id") }}">{{ $entry->title }}</a></td>
                <td>{{ \App\Support\XkarAccess::SECTIONS[$entry->kind] }}</td>
                <td>{{ $status }} @if ($tab === 'scheduled' && \Illuminate\Support\Carbon::parse($date)->isPast()) · Overdue @endif @if ($entry->schedule_error)<br>{{ $entry->schedule_error }}@endif</td>
                <td>{{ \Illuminate\Support\Carbon::parse($date)->format('d M Y, H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="4">No entries in this queue.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@include('xkar-cms.workflow-pagination', ['items' => $entries])
@endsection
