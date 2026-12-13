@extends('xkar-cms.workspace')
@section('title', 'Compare Revisions')
@section('content')
<h1>Compare revisions for {{ $entry->title }}</h1>
@include('xkar-cms.page-description', ['description' => 'See what changed between two saved versions.'])
<p><a href="{{ route('xkar.publishing.history', $entry->id) }}">Revision History</a></p>
<div class="card" style="overflow-x:auto">
    <table>
        <thead>
            <tr>
                <th scope="col">Field</th>
                <th scope="col">Before · {{ $before->created_at }} · {{ $before->editor }}</th>
                <th scope="col">{{ $after ? "After · $after->created_at · $after->editor" : 'Current content' }}</th>
            </tr>
        </thead>
        <tbody>
        @php
            $changed = false;
        @endphp
        @foreach ($fields as $field => $label)
            @php
                $old = (string) ($left[$field] ?? '');
                $new = (string) ($right[$field] ?? '');
            @endphp
            @continue($old === $new)
            @php
                $changed = true;
            @endphp
            <tr>
                <th scope="row">{{ $label }}</th>
                <td style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $old }}</td>
                <td style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $new }}</td>
            </tr>
        @endforeach
        @unless ($changed)
            <tr><td colspan="3">These versions have the same content.</td></tr>
        @endunless
        </tbody>
    </table>
</div>
<form method="post" action="{{ route('xkar.publishing.restore', $before->id) }}">
    @csrf
    <button type="submit">Copy before version to new draft</button>
</form>
@endsection
