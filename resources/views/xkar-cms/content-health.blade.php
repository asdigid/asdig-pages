@extends('xkar-cms.workspace')
@section('title', 'Content Health')
@section('content')
<h1>Content Health</h1>
@include('xkar-cms.page-description', ['description' => 'Check published content for broken links, missing image descriptions, and SEO issues.'])

<nav class="xkar-menu-tabs" aria-label="Content section">
    <a href="{{ route('xkar.editorial.health') }}" @if ($kind === null) aria-current="page" @endif>All sections</a>
    @foreach (\App\Support\XkarAccess::SECTIONS as $section => $label)
        <a href="{{ route('xkar.editorial.health', ['section' => $section]) }}" @if ($kind === $section) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@if ($entries->count())
    <p role="status">Checked {{ $entries->firstItem() }}–{{ $entries->lastItem() }} of {{ $entries->total() }} entries.
        {{ $reports->filter()->count() }} with findings on this page.</p>
@endif
<div class="card" style="overflow-x:auto">
    <table>
        <thead><tr><th scope="col">Entry</th><th scope="col">Section</th><th scope="col">Findings</th><th scope="col">Actions</th></tr></thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr>
                <th scope="row">{{ $entry->title }}</th>
                <td>{{ \App\Support\XkarAccess::SECTIONS[$entry->kind] }}</td>
                <td>
                    @if ($reports[$entry->id])
                        <ul>
                            @foreach ($reports[$entry->id] as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    @else
                        No findings
                    @endif
                </td>
                <td>
                    <a href="{{ url("admin/$entry->kind/$entry->id") }}">Edit</a>
                    · <a href="{{ route('xkar.editorial.checks', [$entry->kind, $entry->id]) }}">Checks and SEO preview</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">No published entries on this page.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@include('xkar-cms.workflow-pagination', ['items' => $entries])
@endsection
