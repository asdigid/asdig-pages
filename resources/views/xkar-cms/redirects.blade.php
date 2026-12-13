@extends('xkar-cms.workspace')
@section('title', 'URL Redirects')
@section('content')
<h1>Settings</h1>
@include('xkar-cms.page-description', ['description' => 'Configure site defaults, homepage sections, and publishing preferences.'])
@include('xkar-cms.settings-tabs', ['settingsTab' => 'redirects'])
<h2>URL Redirects</h2>
@include('xkar-cms.page-description', ['description' => 'Review old URLs and where they send visitors.'])
@include('xkar-cms.workflow-feedback')
<div class="card" style="overflow-x:auto">
    <table>
        <thead><tr><th scope="col">Previous URL</th><th scope="col">Current destination</th><th scope="col">Actions</th></tr></thead>
        <tbody>
        @forelse ($redirects as $redirect)
            @php
                $entry = $entries->get($redirect->entry_id);
                $destination = $entry && $entry->published ? \App\Support\XkarPublishing::path($entry) : null;
            @endphp
            <tr>
                <td>{{ $redirect->path }}</td>
                <td>
                    @if ($destination && $destination !== $redirect->path)
                        <a href="{{ url($destination) }}">{{ $destination }}</a>
                    @elseif ($destination)
                        Current URL
                    @else
                        Destination unavailable
                    @endif
                </td>
                <td>
                    <form method="post" action="{{ route('xkar.workflow.redirects.delete') }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="path" value="{{ $redirect->path }}">
                        <button type="submit">Remove redirect</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3">No redirects have been recorded.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@include('xkar-cms.workflow-pagination', ['items' => $redirects])
@endsection
