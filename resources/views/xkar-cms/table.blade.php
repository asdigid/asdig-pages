@php
    $pageMode = $kind === 'pages';
    $canPublish = \App\Support\XkarAccess::level(auth()->id(), $kind) >= 3;
    $storyMode = $kind === 'stories';
    $storyCategoryNames = $storyMode
        ? \Illuminate\Support\Facades\DB::table('xkar_story_categories')->pluck('name', 'id')
        : collect();
@endphp
<div class="cms-table-scroll">
<table class="cms-table">
    <thead><tr>
        @if ($canPublish && $kind === 'portfolio')
            <th scope="col" class="xkar-portfolio-check">
                <input type="checkbox" data-portfolio-select-all aria-label="Select all projects on this page">
            </th>
        @endif
        @if ($canPublish && $kind === 'pages')
            <th scope="col" class="xkar-page-check">
                <input type="checkbox" data-page-select-all aria-label="Select all visible pages">
            </th>
        @endif
        @if ($canPublish && $kind === 'stories')
            <th scope="col" class="xkar-story-check">
                <input type="checkbox" data-story-select-all aria-label="Select all stories on this page">
            </th>
        @endif
        
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @include('xkar-cms.sort-header', ['sortKey' => 'title', 'sortLabel' => 'Title']) @else <th scope="col">Title</th> @endif
        
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @include('xkar-cms.sort-header', ['sortKey' => 'slug', 'sortLabel' => 'Slug']) @else <th scope="col">Slug</th> @endif
        
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @include('xkar-cms.sort-header', ['sortKey' => 'status', 'sortLabel' => 'Status']) @else <th scope="col">Status</th> @endif
        
        @if ($pageMode)<th scope="col">Parent</th>
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @include('xkar-cms.sort-header', ['sortKey' => 'order', 'sortLabel' => 'Order']) @else <th scope="col">Order</th> @endif
        @endif
        @if ($storyMode)
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @include('xkar-cms.sort-header', ['sortKey' => 'category', 'sortLabel' => 'Category']) @else <th scope="col">Category</th> @endif
        
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @include('xkar-cms.sort-header', ['sortKey' => 'featured', 'sortLabel' => 'Featured']) @else <th scope="col">Featured</th> @endif
        @endif
        
        @if ($kind === 'portfolio') {{-- xkar-portfolio-order-column --}}
            @include('xkar-cms.sort-header', ['sortKey' => 'order', 'sortLabel' => 'Order'])
        @endif
        @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @include('xkar-cms.sort-header', ['sortKey' => 'updated', 'sortLabel' => 'Updated']) @else <th scope="col">Updated</th> @endif
        <th scope="col">Action</th>
    </tr></thead>
    <tbody>
    @forelse ($entries as $item)
        <tr data-page-id="{{ $pageMode ? $item->id : '' }}" @if (in_array($kind, ['pages', 'stories', 'portfolio'], true)) @if ($pageMode) data-parent-id="{{ $item->parent_id }}" @endif data-edit-row data-edit-url="{{ url("admin/$kind/$item->id") }}" @endif>
            @if ($canPublish && $kind === 'portfolio')
                <td class="xkar-portfolio-check">
                    <input type="checkbox" name="projects[]" value="{{ $item->id }}" data-portfolio-select aria-label="Select {{ $item->title }}">
                </td>
            @endif
            @if ($canPublish && $kind === 'pages')
                <td class="xkar-page-check">
                    <input type="checkbox" name="pages[]" value="{{ $item->id }}" data-page-select aria-label="Select {{ $item->title }}">
                </td>
            @endif
            @if ($canPublish && $kind === 'stories')
                <td class="xkar-story-check">
                    <input type="checkbox" name="stories[]" value="{{ $item->id }}" data-story-select aria-label="Select {{ $item->title }}">
                </td>
            @endif
            <td @class(['cms-child' => $pageMode && $item->parent_id !== null, 'xkar-page-title' => $pageMode])>
                @if ($pageMode)
                    <span class="xkar-page-title-line">
                        @if ($canPublish)
                            <button type="button" draggable="true" data-cms-grip aria-label="Move {{ $item->title }}" title="Drag to reorder, nest, or unnest">⠿</button>
                        @endif
                        <span>{{ $item->title }}</span>
                    </span>
                @elseif (in_array($kind, ['stories', 'portfolio'], true))
                    {{ $item->title }}
                @endif
                @if (in_array($kind, ['pages', 'stories', 'portfolio'], true))
                <a class="xkar-keyboard-edit" data-row-edit aria-label="Edit {{ $item->title }}"
                    href="{{ url("admin/$kind/$item->id") }}">Edit</a>
                @else <a href="{{ url("admin/$kind/$item->id") }}">{{ $item->title }}</a> @endif
            </td>
            <td class="xkar-content-slug">{{ $item->slug }}</td>
            <td><span class="cms-status {{ $item->published ? 'cms-status--published' : 'cms-status--draft' }}">{{ \App\Support\XkarWorkflow::STATUSES[\App\Support\XkarWorkflow::status($item)] }}</span></td>
            @if ($pageMode)
                <td>{{ $pageParents->get($item->parent_id) ?? '—' }}</td><td>{{ $item->display_order }}</td>
            @endif
            @if ($storyMode)
                <td>{{ $storyCategoryNames->get($item->story_category_id) ?? 'Uncategorized' }}</td>
                <td>{{ $item->featured ? 'Yes' : '—' }}</td>
            @endif
            @if ($kind === 'portfolio')
                <td>{{ $item->display_order }}</td>
            @endif
            <td>{{ substr($item->updated_at, 0, 10) }}</td>
            @if (in_array($kind, ['pages', 'stories', 'portfolio'], true))
            <td class="xkar-row-actions">
                @if ($pageMode && $canPublish && $item->parent_id !== null)
                    <button type="button" data-page-outdent aria-label="Move {{ $item->title }} to top level">Move to top level</button>
                @endif
                <a data-row-preview data-preview-title="{{ $item->title }}" aria-label="Preview {{ $item->title }}"
                    href="{{ url("admin/$kind/$item->id/preview") }}">Preview</a>
            </td>
            @else
            <td><a href="{{ url("admin/$kind/$item->id/preview") }}">Preview</a></td>
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ match ($kind) { 'pages' => $canPublish ? 8 : 7, 'stories' => $canPublish ? 8 : 7, 'portfolio' => $canPublish ? 7 : 6, default => 5 } }}">No matching entries.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@if ($entries instanceof \Illuminate\Pagination\AbstractPaginator)
    <nav class="cms-pagination" aria-label="Content pages">
        @if ($entries->previousPageUrl()) <a href="{{ $entries->previousPageUrl() }}">Previous</a> @endif
        <span>Page {{ $entries->currentPage() }}@if ($entries instanceof \Illuminate\Pagination\LengthAwarePaginator) of {{ $entries->lastPage() }}@endif</span>
        @if ($entries->nextPageUrl()) <a href="{{ $entries->nextPageUrl() }}">Next</a> @endif
    </nav>
@endif
