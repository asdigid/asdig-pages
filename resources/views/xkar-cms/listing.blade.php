@if ($kind === 'portfolio')
    @include('xkar-cms.portfolio-list')
    @include('xkar-cms.saved-preview-dialog')
    @include('xkar-cms.bulk-confirm-dialog')
@else
@if ($kind === 'pages')
    @include('xkar-cms.page-list')
@else
@if ($kind === 'stories')
    @include('xkar-cms.story-list')
@else
<section data-cms-list data-publishing-list @if ($kind === 'pages') data-reorder="{{ route('xkar.admin.pages.reorder') }}" @endif>
    <h2>{{ $sections[$kind] }}</h2>
    <form class="cms-filters" method="get" action="{{ url('admin/'.$kind) }}">
        <label>Search <input name="q" type="search" maxlength="100" placeholder="Title or slug" value="{{ request('q') }}"></label>
        <label>Status <select name="status">
            <option value="">All statuses</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
        </select></label>
        <button type="submit">Filter</button>
        <a data-cms-reset href="{{ url('admin/'.$kind) }}">Clear</a>
    </form>
    @if ($kind === 'pages')
        <p>Drag a page onto the top or bottom of a row to reorder it, or onto the middle to make it a child. You can also set Parent page and Display order in the editor.</p>
    @endif
    <p data-cms-status role="status" aria-live="polite"></p>
    <div data-cms-results>@include('xkar-cms.table')</div>
</section>
@endif
@endif
@if (in_array($kind, ['pages', 'stories'], true))
    @include('xkar-cms.saved-preview-dialog')
    @include('xkar-cms.bulk-confirm-dialog')
@endif
@endif
