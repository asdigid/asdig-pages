@extends('xkar-cms.workspace')
@section('title', 'Trash')
@section('content')
@include('xkar-cms.content-workflow-header', ['workflowTitle' => 'Trash'])
@include('xkar-cms.page-description', ['description' => 'Review deleted content and restore entries as drafts.'])
@include('xkar-cms.workflow-feedback')
<div class="card" style="overflow-x:auto">
    <table>
        <thead><tr><th scope="col">Title</th><th scope="col">Section</th><th scope="col">Trashed</th><th scope="col">Actions</th></tr></thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr>
                <td>{{ $entry->title }}</td>
                <td>{{ \App\Support\XkarAccess::SECTIONS[$entry->kind] }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($entry->deleted_at)->format('d M Y, H:i') }}</td>
                <td>
                    <form method="post" action="{{ route('xkar.workflow.restore', [$entry->kind, $entry->id]) }}">
                        @csrf
                        <button type="submit">Restore as draft</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Trash is empty.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@include('xkar-cms.workflow-pagination', ['items' => $entries])
@endsection
