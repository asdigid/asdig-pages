@extends('xkar-cms.workspace')
@php
    $adminPageTitle = $sections[$kind] ?? ($kind === 'settings' ? 'Settings' : 'Administration');
    $adminPageDescription = match ($kind) {
        'pages' => 'Manage website pages, arrange their hierarchy, and publish updates.',
        'stories' => 'Write and publish stories, news, and announcements.',
        'portfolio' => 'Manage the projects showcased in your portfolio.',
        'settings' => 'Configure site defaults, homepage sections, and publishing preferences.',
        default => 'Manage your website content and settings.',
    };
@endphp
@section('title', $adminPageTitle)
@section('content')
@if (in_array($kind, ['pages', 'stories', 'portfolio'], true))
    @push('xkar-cms-head')
        <link data-xkar-page-style rel="stylesheet" href="/xkar-cms-list.css">
        <link data-xkar-page-style rel="stylesheet" href="/xkar-cms-editor-width.css">
        <link data-xkar-page-style rel="stylesheet" href="/xkar-editor-labels.css">
        <link data-xkar-page-style rel="stylesheet" href="/xkar-publishing.css">
        @if ($kind === 'stories')
        <link data-xkar-page-style rel="stylesheet" href="/xkar-story-modal.css">
    @endif
    @endpush
@endif
<section><div class="wrap">
    <h1>{{ $adminPageTitle }}</h1>
    @include('xkar-cms.page-description', ['description' => $adminPageDescription])
    @if (isset(\App\Support\XkarAccess::SECTIONS[$kind]))
        @include('xkar-cms.content-tabs', ['contentSection' => $kind])
    @endif
    @if ($kind === 'settings')
        @include('xkar-cms.settings-tabs', ['settingsTab' => 'general'])
        <h2>General Settings</h2>
        @include('xkar-cms.page-description', ['description' => 'Manage site defaults, editor options, member access, and story discussions.'])
    @elseif (!$editorMode && isset(\App\Support\XkarAccess::SECTIONS[$kind]))
        <h2>{{ ['pages' => 'Page List', 'stories' => 'Story List', 'portfolio' => 'Project List'][$kind] }}</h2>
        @include('xkar-cms.page-description', ['description' => 'Find entries, check their publishing status, and open them for editing.'])
    @endif
    @if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
    @if ($errors->any())
        <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @if ($kind === 'settings')
        <form class="contact-form" method="post" action="{{ url('admin/settings') }}">
            @csrf
            <label for="description">Site description</label>
            <input id="description" name="description" maxlength="160" value="{{ old('description', $description) }}">
            @php
                $storyOptions = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')
                    ->whereIn('key', ['stories_per_page', 'featured_story_limit'])->pluck('value', 'key');
            @endphp
            <label for="stories_per_page">Stories per page</label>
            <input id="stories_per_page" name="stories_per_page" type="number" min="1" max="100" required value="{{ old('stories_per_page', $storyOptions->get('stories_per_page', 12)) }}">
            <label for="featured_story_limit">Featured stories on homepage</label>
            <input id="featured_story_limit" name="featured_story_limit" type="number" min="0" max="3" required value="{{ old('featured_story_limit', $storyOptions->get('featured_story_limit', 1)) }}">
            <p>Featured stories take up to this many of the three homepage story slots. The other slots show the latest stories.</p>
            @include('xkar-cms.editor-format-setting')
            <button class="button">Save settings</button>
        </form>
        @include('xkar-cms.user-dashboard-settings')
        @include('xkar-cms.discussion-settings')
    @else
        @if (!in_array($kind, ['pages', 'stories', 'portfolio'], true))
        <h2>{{ $sections[$kind] }}</h2>
        <ul>
            @foreach ($entries as $item)
                <li><a href="{{ url("admin/$kind/$item->id") }}">{{ $item->title }}</a> · {{ $item->published ? 'Published' : 'Draft' }}</li>
            @endforeach
        </ul>
        {{ $entries->links() }}
        @endif
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true))
            @unless ($editorMode)
                @if ($kind === 'stories')
            @unless ($kind === 'stories') {{-- xkar-story-list-own-action --}}
            @unless ($kind === 'pages') {{-- xkar-page-list-own-action --}}
            @unless ($kind === 'portfolio') {{-- xkar-portfolio-list-own-action --}}
                    <p><a class="text-link" data-new-entry href="{{ url('admin/stories').'?editor=1' }}">New story</a></p>
            @endunless
            @endunless
            @endunless
                @else
            @unless ($kind === 'stories') {{-- xkar-story-list-own-action --}}
            @unless ($kind === 'pages') {{-- xkar-page-list-own-action --}}
            @unless ($kind === 'portfolio') {{-- xkar-portfolio-list-own-action --}}
                <p><a class="text-link" data-new-entry href="{{ url('admin/'.$kind).'?editor=1' }}">New {{ $kind === 'pages' ? 'page' : ($kind === 'stories' ? 'story' : 'project') }}</a></p>
            @endunless
            @endunless
            @endunless
                @endif
            @endunless
        @endif
        @if ($editorMode)
        <p><a data-publishing-back href="{{ url('admin/'.$kind) }}">Back to {{ $sections[$kind] }}</a></p>
        @if ($entry && $kind !== 'stories')
            <p><a href="{{ url("admin/$kind") }}">New item</a> · <a href="{{ url("admin/$kind/$entry->id/preview") }}">Preview saved version</a></p>
            @if ($entry->published)
                @php
                    $permalinkParent = $kind === 'pages' && $entry->parent_id !== null
                        ? \Illuminate\Support\Facades\DB::table('xkar_cms_entries')->where('id', $entry->parent_id)->first()
                        : null;
                    $permalink = $permalinkParent
                        ? route('xkar.pages.child', [$permalinkParent->slug, $entry->slug])
                        : url("$kind/$entry->slug");
                @endphp
                @if ($permalinkParent && !$permalinkParent->published)
                    <p>Publish the parent page to make this page public.</p>
                @else
                    <p>Permalink <a href="{{ $permalink }}">{{ $permalink }}</a></p>
                @endif
            @endif
        @endif
        <div data-editor-recovery hidden class="card" role="status">
            <p data-editor-recovery-message></p>
            <button type="button" data-editor-recovery-restore>Restore local edits</button>
            <button type="button" data-editor-recovery-discard>Discard local edits</button>
        </div>
        <form class="contact-form publishing-editor" data-publishing-editor
            data-recovery-user="{{ auth()->id() }}" data-recovery-path="/{{ request()->path() }}"
            data-recovery-clear-path="{{ session('editor_saved.path') }}"
            data-recovery-clear-submission="{{ session('editor_saved.submission') }}"
            data-recovery-rich-url="{{ route('xkar.editorial.recover', $kind) }}" @if (in_array($kind, ['pages', 'stories'], true)) data-xkar-editor-layout="{{ $kind }}" @endif method="post" action="{{ url('admin/'.$kind.($entry ? '/'.$entry->id : '')) }}">
            @csrf
            @include('xkar-cms.editor-fields')
            @if ($kind === 'stories')
                @include('xkar-cms.story-fields')
            @endif
            <label for="title">Title</label>
            <input id="title" name="title" maxlength="160" value="{{ old('title', $entry->title ?? '') }}" required>
            @if ($entry)
                <input type="hidden" name="editor_version" value="{{ \App\Support\XkarEditorialActivity::version($entry) }}">
            @endif
            <input type="hidden" name="editor_submission" value="">
            <label for="slug">Permalink slug</label>
            <input id="slug" name="slug" data-xkar-slug="{{ !$entry ? 'new' : ($entry->published ? 'published' : 'existing') }}" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug', $entry->slug ?? '') }}" required>
            <p>Published URL starts with <code>/{{ $kind }}/</code>. Keep the slug after sharing a link.</p>
            @if ($entry)
                <button type="button" data-xkar-generate-slug>Generate from title</button>
            @endif
            <label for="summary">Summary</label>
            <textarea id="summary" name="summary" maxlength="500" rows="3">{{ old('summary', $entry->summary ?? '') }}</textarea>
            @include('xkar-cms.editor-extra')
            <label id="xkar-rich-content-label" for="body">Content</label>
            <div class="publishing-format" aria-label="Markdown formatting">
                <button type="button" data-format="bold">Bold</button>
                <button type="button" data-format="heading">Heading</button>
                <button type="button" data-format="list">List item</button>
                <button type="button" data-format="image">Insert selected image</button>
                <a href="{{ route('xkar.publishing.media') }}" target="_blank" rel="noopener">Media library</a>
            </div>
            <textarea id="body" name="body" maxlength="30000" rows="10" required>{{ old('body', $entry->body ?? '') }}</textarea>
            @if (in_array($kind, ['pages', 'stories'], true)) @include('xkar-cms.rich-editor') @endif
            @if (\App\Support\XkarAccess::level(auth()->id(), $kind) >= 3)
            <label for="published">Status</label>
            <select id="published" name="published">
                <option value="0" @selected((string) old('published', $entry->published ?? 0) === '0')>Draft</option>
                <option value="1" @selected((string) old('published', $entry->published ?? 0) === '1')>Published</option>
            </select>
            @else
                <input type="hidden" name="published" value="0">
            @endif
            @include('xkar-cms.story-editor-saved')
            <div class="publishing-actions">
                @include('xkar-cms.editorial-actions')
                <button class="button" name="intent" value="save">Save</button>
                <button type="submit" name="intent" value="preview" formtarget="_blank">Preview changes</button>
                @if ($entry && \App\Support\XkarAccess::context(auth()->id())['admin'])<a href="{{ route('xkar.publishing.history', $entry->id) }}">Revision history</a>@endif
            </div>
        </form>
        @include('xkar-cms.editorial-review')
        @include('xkar-cms.editor-workflow')
        @else
            <div hidden data-publishing-editor-token>@csrf</div>
            @include('xkar-cms.listing')
        @endif
    @endif
</div></section>
@endsection
