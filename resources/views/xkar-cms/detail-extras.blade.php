@if ($entry->kind === 'pages')
    @if (isset($parentPage))
        <p><a href="{{ url('/pages/'.$parentPage->slug) }}">Back to {{ $parentPage->title }}</a></p>
    @elseif ($entry->parent_id === null)
        @include('xkar-cms.child-page-layout', ['layoutParent' => $entry])
    @endif
@elseif ($entry->kind === 'portfolio')
    @if ($entry->screenshot_url)
        <p><img src="{{ $entry->screenshot_url }}" alt="{{ $entry->title }} screenshot" loading="lazy" style="max-width:100%;height:auto"></p>
    @endif
    @if ($entry->project_url)
        <p><a class="text-link" href="{{ $entry->project_url }}">Visit {{ $entry->title }}</a></p>
    @endif
@endif
