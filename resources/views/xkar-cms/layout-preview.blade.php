@extends('xkar-cms.workspace')
@section('title', 'Website Layout Preview')
@section('content')
<h1>Website Layout Preview</h1>
@include('xkar-cms.page-description', ['description' => 'Preview homepage and navigation drafts on desktop or mobile before publishing.'])
@include('xkar-cms.workflow-feedback')
<p><a href="{{ route('xkar.publishing.menu') }}">Edit navigation</a>
    · <a href="{{ route('xkar.publishing.website') }}">Edit homepage</a></p>
@if (!empty($state['draft']))
    <p>Draft changes:
        {{ implode(' and ', array_intersect_key(['public_menu' => 'Navigation', 'publishing_home' => 'Homepage'], $state['draft'])) }}.
    </p>
@else
    <p>Showing the live layout. Save navigation or homepage changes to create a draft.</p>
@endif
<nav class="xkar-menu-tabs" aria-label="Preview viewport">
    @foreach (['desktop' => 'Desktop', 'mobile' => 'Mobile'] as $mode => $label)
        <a href="{{ route('xkar.layout.preview', ['device' => $mode]) }}" @if ($mode === $device) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<div style="overflow:auto;padding:.5rem 0">
    <iframe title="{{ ucfirst($device) }} website preview" src="{{ route('xkar.layout.frame', ['version' => $version]) }}"
        sandbox="allow-scripts" style="display:block;margin-inline:auto;width:{{ $device === 'mobile' ? '390px' : '1280px' }};height:70vh;border:1px solid #c9d6e6"></iframe>
</div>
@if (!empty($state['draft']) || !empty($state['previous']))
    <form method="post" action="{{ route('xkar.layout.promote') }}">
        @csrf
        <input type="hidden" name="version" value="{{ $version }}">
        @if (!empty($state['draft']))
            <button type="submit" name="action" value="apply">Apply draft to live site</button>
        @endif
        @if (!empty($state['previous']))
            <details>
                <summary>Restore previous layout</summary>
                <p>This replaces the live navigation and homepage layout. Saved drafts remain available.</p>
                <button type="submit" name="action" value="restore">Confirm restore</button>
            </details>
        @endif
    </form>
@endif
@endsection
