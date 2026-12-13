@extends('xkar-cms.workspace')
@section('title', 'Content')
@push('xkar-cms-head')
    <link data-xkar-page-style rel="stylesheet" href="{{ asset('xkar-unified-content.css') }}?v=title-spacing-1">
@endpush
@section('content')
<section class="xkar-content-list" data-unified-content>
    <header class="xkar-content-heading">
        <div>
            <h1>Content</h1>
            @include('xkar-cms.page-description', ['description' => 'Find and manage pages, stories, and portfolio projects.'])
        </div>
        <details class="xkar-content-actions">
            <summary class="button">Add content</summary>
            <div>
                @foreach (['pages' => 'New page', 'stories' => 'New story', 'portfolio' => 'New project'] as $kind => $label)
                    @if (isset($sections[$kind]))
                        <a href="{{ url('admin/'.$kind).'?editor=1' }}">{{ $label }}</a>
                    @endif
                @endforeach
            </div>
        </details>
    </header>
    @include('xkar-cms.content-tabs', ['contentSection' => $section])
    <h2>{{ ['pages' => 'Page List', 'stories' => 'Story List', 'portfolio' => 'Project List'][$section] ?? 'Content List' }}</h2>
    @include('xkar-cms.page-description', ['description' => 'Search and filter entries by title, author, or publishing status.'])
    <form class="xkar-content-filters card" data-unified-filters method="get" action="{{ route('xkar.content.index') }}">
        @if ($section) <input type="hidden" name="section" value="{{ $section }}"> @endif
        <label>Title or slug<input type="search" name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}"></label>
        <label>Author<input type="search" name="author" maxlength="120" value="{{ $filters['author'] ?? '' }}"></label>
        <label>Status<select name="status">
            <option value="">All statuses</option>
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
        </select></label>
        <label>Sort<select name="sort">
            <option value="newest" @selected($sort === 'newest')>Recently updated</option>
            <option value="oldest" @selected($sort === 'oldest')>Oldest updated</option>
            <option value="title" @selected($sort === 'title')>Title A–Z</option>
        </select></label>
        <div class="xkar-content-filter-actions">
            <a data-unified-reset href="{{ route('xkar.content.index', $section ? ['section' => $section] : []) }}">Reset</a>
        </div>
    </form>

    <p data-unified-status role="status"></p>
    <div data-unified-results>
    <div class="xkar-content-list-meta">
        <p>{{ $entries->total() }} {{ Illuminate\Support\Str::plural('entry', $entries->total()) }}</p>
        @if ($section)
            <a href="{{ url('admin/'.$section) }}">{{ $section === 'pages' ? 'Page hierarchy' : $sections[$section].' tools' }}</a>
        @endif
    </div>
    <div class="xkar-content-table-frame card" tabindex="0" role="region" aria-label="Content results">
        <table class="cms-table xkar-content-table">
            <thead><tr>
                <th scope="col">Title</th><th scope="col" class="xkar-content-secondary">Type</th>
                <th scope="col" class="xkar-content-secondary">Author</th><th scope="col">Status</th>
                <th scope="col" class="xkar-content-secondary">Updated</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                @php
                    $state = \App\Support\XkarWorkflow::status($entry);
                    $editor = url("admin/$entry->kind/$entry->id");
                    $updated = \Illuminate\Support\Carbon::parse($entry->updated_at);
                @endphp
                <tr data-unified-row>
                    <th scope="row">
                        <a data-unified-edit href="{{ $editor }}">{{ $entry->title }}</a>
                        <small class="xkar-content-mobile-meta">{{ $sections[$entry->kind] }} · {{ $entry->author_name ?? '—' }} · {{ $updated->format('d M Y') }}</small>
                    </th>
                    <td class="xkar-content-secondary">{{ $sections[$entry->kind] }}</td>
                    <td class="xkar-content-secondary">{{ $entry->author_name ?? '—' }}</td>
                    <td><span class="xkar-content-status xkar-content-status--{{ $state }}">{{ $statuses[$state] }}</span></td>
                    <td class="xkar-content-secondary"><time datetime="{{ $updated->toIso8601String() }}">{{ $updated->format('d M Y, H:i') }}</time></td>
                    <td>
                        <details class="xkar-content-actions">
                            <summary aria-label="Actions for {{ $entry->title }}">Actions</summary>
                            <div>
                                <a href="{{ $editor }}">Edit</a>
                                <a href="{{ $editor }}/preview" target="_blank" rel="noopener">Preview</a>
                                @if ($isAdmin)
                                    <a href="{{ route('xkar.publishing.history', $entry->id) }}">Revision history</a>
                                @endif
                            </div>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No content matches these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('xkar-cms.workflow-pagination', ['items' => $entries])
    </div>
</section>
@endsection
