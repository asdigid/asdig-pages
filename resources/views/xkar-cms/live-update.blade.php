@extends('xkar-cms.workspace')
@section('title', 'Live Update')
@section('content')
<h1>Update for {{ $entry->title }}</h1>
@include('xkar-cms.page-description', ['description' => 'Review changes to a published entry and manage when they go live.'])
<p><a href="{{ route('xkar.live.inbox') }}">My Work</a> · {{ \App\Support\XkarLiveUpdates::STATES[$proposal->state] }}</p>
@include('xkar-cms.workflow-feedback')
@if ($proposal->review_note)
    <section class="card"><h2>Feedback</h2><p style="white-space:pre-wrap">{{ $proposal->review_note }}</p></section>
@endif
@if ($proposal->schedule_error)
    <p role="status">{{ $proposal->schedule_error }}</p>
@endif
@if ($problem && !in_array($proposal->state, ['applied', 'discarded', 'rolled_back'], true))
    <p role="status">{{ $problem }}</p>
@endif
@if ($proposal->scheduled_at)
    <p>Scheduled for {{ $proposal->scheduled_at }} ({{ config('app.timezone') }}).</p>
@endif
<form class="contact-form" method="post" action="{{ route('xkar.live.action', [$entry->kind, $proposal->id]) }}">
    @csrf
    <input type="hidden" name="version" value="{{ $proposal->version }}">
    @if (!$problem && in_array($proposal->state, ['draft', 'changes_requested'], true))
        @foreach (\App\Support\XkarLiveUpdates::FIELDS as $field => $label)
            <label for="update-{{ $field }}">{{ $label }}</label>
            @if (in_array($field, ['summary', 'body'], true))
                <textarea id="update-{{ $field }}" name="{{ $field }}" maxlength="{{ $field === 'body' ? 30000 : 500 }}" rows="{{ $field === 'body' ? 12 : 3 }}" @required($field === 'body')>{{ old($field, $content[$field] ?? '') }}</textarea>
            @else
                <input id="update-{{ $field }}" name="{{ $field }}" value="{{ old($field, $content[$field] ?? '') }}" maxlength="160" @required($field === 'title')>
            @endif
        @endforeach
        <p>Content format: {{ $entry->body_format }}.</p>
        <div>
            <button type="submit" name="intent" value="save">Save update</button>
            <button type="submit" name="intent" value="submit">Submit for review</button>
        </div>
    @else
        <details class="card" open>
            <summary>Proposed content</summary>
            @foreach (\App\Support\XkarLiveUpdates::FIELDS as $field => $label)
                <h2>{{ $label }}</h2>
                <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $content[$field] ?? '' }}</p>
            @endforeach
        </details>
    @endif
    @if (!$problem && $level >= 2 && in_array($proposal->state, ['in_review', 'ready', 'scheduled'], true))
        @if ($proposal->state === 'in_review')
            <button type="submit" name="intent" value="approve">Approve update</button>
        @endif
        <label for="update-note">Feedback for the author</label>
        <textarea name="review_note" id="update-note" rows="3" maxlength="2000">{{ old('review_note') }}</textarea>
        <button type="submit" name="intent" value="changes">Request changes</button>
    @endif
    @if (!$problem && $level >= 3 && $proposal->state === 'ready')
        <button type="submit" name="intent" value="apply">Apply update now</button>
        <label for="update-schedule">Schedule ({{ config('app.timezone') }})</label>
        <input type="datetime-local" id="update-schedule" name="scheduled_at" value="{{ old('scheduled_at') }}">
        <button type="submit" name="intent" value="schedule">Schedule update</button>
    @endif
    @if ($level >= 3 && $proposal->state === 'scheduled')
        <button type="submit" name="intent" value="cancel">Cancel schedule</button>
    @endif
    @if ($level >= 3 && $proposal->state === 'applied')
        <details>
            <summary>Roll back update</summary>
            <button type="submit" name="intent" value="rollback">Restore previous live content</button>
        </details>
    @endif
    @if (($level >= 3 || $proposal->author_id == auth()->id()) && !in_array($proposal->state, ['applied', 'discarded', 'rolled_back'], true))
        <details>
            <summary>Discard proposal</summary>
            <button type="submit" name="intent" value="discard" formnovalidate>Confirm discard</button>
        </details>
    @endif
</form>
@endsection
