<section data-page-list data-reorder="{{ route('xkar.admin.pages.reorder') }}" aria-label="Pages list">
    <div class="xkar-story-list-toolbar">
        <a class="button xkar-list-create" data-new-entry href="{{ url('admin/pages').'?editor=1' }}"><span aria-hidden="true">+</span> New page</a>
    </div>
    <form class="cms-filters xkar-story-filters" data-page-filters method="get" action="{{ url('admin/pages') }}">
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
        <label>Hierarchy
            <select name="hierarchy">
                <option value="">All pages</option>
                <option value="top" @selected(request('hierarchy') === 'top')>Top-level pages</option>
                <option value="child" @selected(request('hierarchy') === 'child')>Child pages</option>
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
        <a class="xkar-list-reset" data-page-reset href="{{ url('admin/pages') }}">Reset</a>
    </form>
    <p data-page-order-help @if (\App\Support\XkarAccess::level(auth()->id(), $kind) < 3) hidden @endif>Drag up or down to reorder siblings. Drag right on a row to nest it under the preceding top-level page, or left to unnest. You can also use Move to top level.</p>
    <p data-page-list-status role="status" aria-live="polite"></p>
    <form data-page-bulk method="post" action="{{ route('xkar.admin.pages.bulk') }}">
        @csrf
        @if (\App\Support\XkarAccess::level(auth()->id(), $kind) >= 3)
        <div class="xkar-story-bulk-toolbar">
            <label for="xkar-page-bulk-action">Bulk action</label>
            <select id="xkar-page-bulk-action" name="action" required>
                <option value="">Choose an action</option>
                <option value="publish">Publish</option>
                <option value="draft">Move to draft</option>
            </select>
            <button type="submit" data-page-apply>Apply</button>
            <span class="xkar-bulk-result" data-bulk-result role="status"></span>
            <span data-page-selected aria-live="polite"></span>
        </div>
        @endif
        <div data-cms-results>@include('xkar-cms.table')</div>
    </form>
</section>
