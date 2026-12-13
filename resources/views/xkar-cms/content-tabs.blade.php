<nav class="xkar-menu-tabs" aria-label="Content types">
    <a href="{{ route('xkar.content.index') }}" @if (!$contentSection) aria-current="page" @endif>All</a>
    @foreach (\App\Support\XkarAccess::SECTIONS as $tab => $label)
        @if (\App\Support\XkarAccess::level(auth()->id(), $tab) > 0)
            <a href="{{ url('admin/'.$tab) }}" @if ($contentSection === $tab) aria-current="page" @endif>{{ $label }}</a>
        @endif
    @endforeach
</nav>
@php
    $listUrl = $contentSection ? url('admin/'.$contentSection) : route('xkar.content.index');
    $listLabels = ['pages' => 'Page List', 'stories' => 'Story List', 'portfolio' => 'Project List'];
    $workflowScope = $contentSection ? ['section' => $contentSection] : [];
    $canSeeTrash = $contentSection
        ? \App\Support\XkarAccess::level(auth()->id(), $contentSection) >= 3
        : collect(array_keys(\App\Support\XkarAccess::SECTIONS))->contains(fn ($kind) => \App\Support\XkarAccess::level(auth()->id(), $kind) >= 3);
@endphp
<nav class="xkar-menu-tabs" aria-label="Content tools">
    <a href="{{ $listUrl }}" @if (request()->url() === $listUrl || request()->routeIs('xkar.content.index')) aria-current="page" @endif>{{ $listLabels[$contentSection] ?? 'Content List' }}</a>
    @if ($contentSection === 'stories' && \App\Support\XkarAccess::context(auth()->id())['admin'])
        <a href="{{ route('xkar.admin.story-categories') }}" @if (request()->routeIs('xkar.admin.story-categories')) aria-current="page" @endif>Categories</a>
        @include('xkar-cms.story-sidebar')
    @endif
    <a href="{{ route('xkar.workflow.queue', $workflowScope) }}" @if (request()->routeIs('xkar.workflow.queue')) aria-current="page" @endif>Publishing Queue</a>
    @if ($canSeeTrash)
        <a href="{{ route('xkar.workflow.trash', $workflowScope) }}" @if (request()->routeIs('xkar.workflow.trash')) aria-current="page" @endif>Trash</a>
    @endif
</nav>
