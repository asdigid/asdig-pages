@php
    $storyListCategories = \Illuminate\Support\Facades\DB::table('xkar_story_categories')->orderBy('name')->pluck('name', 'id');
@endphp
<section data-story-list aria-label="Story list">
    <div class="xkar-story-list-toolbar">
        <a class="button xkar-list-create" data-new-entry href="{{ url('admin/stories').'?editor=1' }}"><span aria-hidden="true">+</span> New story</a>
    </div>
    <form class="cms-filters xkar-story-filters" data-story-filters method="get" action="{{ url('admin/stories') }}">
        <input type="hidden" name="sort" value="{{ request('sort') }}">
        <input type="hidden" name="direction" value="{{ request('direction') }}">
        <label>Search
            <input name="q" type="search" maxlength="100" placeholder="Title or slug" value="{{ request('q') }}">
        </label>
        <label>Status
            <select name="status">
                <option value="">All statuses</option>
                @foreach (\App\Support\XkarWorkflow::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Category
            <select name="category">
                <option value="">All categories</option>
                <option value="uncategorized" @selected(request('category') === 'uncategorized')>Uncategorized</option>
                @foreach ($storyListCategories as $id => $category)
                    <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <label>Featured
            <select name="featured">
                <option value="">All stories</option>
                <option value="yes" @selected(request('featured') === 'yes')>Featured</option>
                <option value="no" @selected(request('featured') === 'no')>Not featured</option>
            </select>
        </label>
        <label>Entries per page
            <select name="per_page" data-default-value="{{ $kind === 'pages' ? 'all' : '20' }}">
                @if ($kind === 'pages')
                    <option value="all" @selected(request('per_page', 'all') === 'all')>All</option>
                @endif
                @foreach ([10, 20, 50] as $size)
                    <option value="{{ $size }}" @selected((string) request('per_page', $kind === 'pages' ? 'all' : '20') === (string) $size)>{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <a class="xkar-list-reset" data-story-reset href="{{ url('admin/stories') }}">Reset</a>
    </form>
    <p data-story-list-status role="status" aria-live="polite"></p>
    <form data-story-bulk method="post" action="{{ route('xkar.admin.stories.bulk') }}">
        @csrf
        @if (\App\Support\XkarAccess::level(auth()->id(), $kind) >= 3)
        <div class="xkar-story-bulk-toolbar">
            <label for="xkar-story-bulk-action">Bulk action</label>
            <select id="xkar-story-bulk-action" name="action" required>
                <option value="">Choose an action</option>
                <option value="publish">Publish</option>
                <option value="draft">Move to draft</option>
                <option value="feature">Mark as featured</option>
                <option value="unfeature">Remove featured status</option>
            </select>
            <button type="submit" data-story-apply>Apply</button>
            <span class="xkar-bulk-result" data-bulk-result role="status"></span>
            <span data-story-selected aria-live="polite"></span>
        </div>
        @endif
        <div data-cms-results>@include('xkar-cms.table')</div>
    </form>
</section>
