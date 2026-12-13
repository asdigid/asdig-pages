<section data-portfolio-list aria-label="Portfolio projects">
    <div class="xkar-story-list-toolbar">
        <a class="button xkar-list-create" data-new-entry href="{{ url('admin/portfolio').'?editor=1' }}"><span aria-hidden="true">+</span> New project</a>
    </div>
    <form class="cms-filters xkar-story-filters" data-portfolio-filters method="get" action="{{ url('admin/portfolio') }}">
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
        <label>Entries per page
            <select name="per_page" data-default-value="20">
                @foreach ([10, 20, 50] as $size)
                    <option value="{{ $size }}" @selected((string) request('per_page', '20') === (string) $size)>{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <a class="xkar-list-reset" data-portfolio-reset href="{{ url('admin/portfolio') }}">Reset</a>
    </form>
    <p data-portfolio-list-status role="status" aria-live="polite"></p>
    <form data-portfolio-bulk method="post" action="{{ route('xkar.admin.portfolio.bulk') }}">
        @csrf
        @if (\App\Support\XkarAccess::level(auth()->id(), $kind) >= 3)
        <div class="xkar-story-bulk-toolbar">
            <label for="xkar-portfolio-bulk-action">Bulk action</label>
            <select id="xkar-portfolio-bulk-action" name="action" required>
                <option value="">Choose an action</option>
                <option value="publish">Publish</option>
                <option value="draft">Move to draft</option>
            </select>
            <button type="submit" data-portfolio-apply>Apply</button>
            <span class="xkar-bulk-result" data-bulk-result role="status"></span>
            <span data-portfolio-selected aria-live="polite"></span>
        </div>
        @endif
        <div data-cms-results>@include('xkar-cms.table')</div>
    </form>
</section>
