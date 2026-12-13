@extends('xkar-cms.workspace')
@section('title', 'Dashboard')
@push('xkar-cms-head')
    <link data-xkar-page-style rel="stylesheet" href="/xkar-dashboard-widgets.css">
@endpush
@section('content')
<header class="xkar-dashboard-heading">
    <div>
        <h1>Dashboard</h1>
        @include('xkar-cms.page-description', ['description' => 'See publishing activity, drafts in review, and scheduled updates.'])
    </div>
    <a class="xkar-dashboard-link" href="{{ url('/') }}">View website <span aria-hidden="true">↗</span></a>
</header>
@if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
<div class="xkar-dashboard-widgets">
    <div>
        <details class="xkar-widget" open>
            <summary>Needs attention</summary>
            <div class="xkar-widget-body xkar-tools">
                <a href="{{ route('xkar.content.index', ['status' => 'review']) }}">Awaiting review ({{ $queueCounts['review'] }})</a>
                <a href="{{ route('xkar.content.index', ['status' => 'changes']) }}">Changes requested ({{ $queueCounts['changes'] }})</a>
                <a href="{{ route('xkar.content.index', ['status' => 'ready']) }}">Ready to publish ({{ $queueCounts['ready'] }})</a>
                <a href="{{ route('xkar.workflow.queue', ['tab' => 'scheduled']) }}">Scheduled publications ({{ $queueCounts['scheduled'] }})</a>
            </div>
        </details>
        <details class="xkar-widget" open>
            <summary>At a glance</summary>
            <div class="xkar-widget-body">
                <div class="xkar-overview">
                    @foreach ($sections as $kind => $label)
                        @php $group = $totals->get($kind, collect()); @endphp
                        <a href="{{ url('admin/'.$kind) }}">
                            <strong>{{ $label }}</strong>
                            <span>{{ (int) $group->get(1, 0) }} published · {{ (int) $group->get(0, 0) }} unpublished</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </details>
        <details class="xkar-widget" open>
            <summary>Recent activity</summary>
            @forelse ($recent as $item)
                <div class="xkar-activity-row">
                    <div>
                        <a href="{{ url("admin/$item->kind/$item->id") }}">{{ $item->title }}</a>
                        <small>{{ $sections[$item->kind] }}</small>
                    </div>
                    <div class="xkar-activity-meta">
                        <span class="cms-status {{ $item->published ? 'cms-status--published' : 'cms-status--draft' }}">{{ \App\Support\XkarWorkflow::STATUSES[\App\Support\XkarWorkflow::status($item)] }}</span>
                        <time datetime="{{ \Illuminate\Support\Carbon::parse($item->updated_at)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($item->updated_at)->format('M j, Y') }}</time>
                    </div>
                </div>
            @empty
                <div class="xkar-widget-body"><p>No content activity yet.</p></div>
            @endforelse
        </details>
    </div>
    <div>
        <details class="xkar-widget" open>
            <summary>Quick story draft</summary>
            <div class="xkar-widget-body">
                <form class="contact-form" method="post" action="{{ route('xkar.admin.quick-draft') }}">
                    @csrf
                    @if ($errors->any())
                        <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    @endif
                    <label for="draft-title">Story title</label>
                    <input id="draft-title" name="title" required maxlength="160" value="{{ old('title') }}">
                    <label for="draft-body">Story content</label>
                    <textarea id="draft-body" name="body" required rows="4" maxlength="30000" placeholder="Start with a few notes…">{{ old('body') }}</textarea>
                    <button class="button" type="submit">Save draft</button>
                </form>
            </div>
        </details>
        <details class="xkar-widget" open>
            <summary>Site tools</summary>
            <div class="xkar-widget-body xkar-tools">
                @if (\Illuminate\Support\Facades\Route::has('xkar.publishing.website'))
                    <a href="{{ route('xkar.publishing.website') }}">Homepage settings</a>
                @endif
                @if (\Illuminate\Support\Facades\Route::has('xkar.publishing.media'))
                    <a href="{{ route('xkar.publishing.media') }}">Media Library</a>
                @endif
                <a href="{{ route('xkar.publishing.menu') }}">Navigation</a>
                <a href="{{ route('xkar.workflow.queue', ['tab' => 'recent']) }}">Recently published</a>
                <a href="{{ route('xkar.editorial.activity') }}">Publishing Activity &amp; Scheduler Health</a>
                <a href="{{ route('xkar.editorial.health') }}">Content Health</a>
                <a href="{{ route('xkar.workflow.trash') }}">Trash</a>
                <a href="{{ route('xkar.workflow.redirects') }}">URL Redirects</a>
                <a href="{{ url('admin/settings') }}">CMS Settings</a>
            </div>
        </details>
    </div>
</div>
@endsection
