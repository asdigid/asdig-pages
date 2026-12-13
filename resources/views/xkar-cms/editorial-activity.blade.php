@extends('xkar-cms.workspace')
@section('title', 'Publishing Activity')
@section('content')
<h1>Publishing Activity</h1>
@include('xkar-cms.page-description', ['description' => 'Review publishing actions and check that the scheduler is running.'])
<p><a href="{{ route('xkar.workflow.queue') }}">Publishing Queue</a></p>
<section class="card" aria-labelledby="publishing-health">
    <h2 id="publishing-health">Scheduler Health</h2>
    @if ($health)
        @php
            $lastRun = \Illuminate\Support\Carbon::parse($health['at']);
        @endphp
        <p>Last run <time datetime="{{ $lastRun->toIso8601String() }}">{{ $lastRun->format('d M Y, H:i:s') }}</time>
            · {{ $lastRun->lt(now()->subMinutes(3)) ? 'No recent run' : ($health['ok'] ? 'Completed' : 'Failed') }}
            @if ($health['ok']) · {{ $health['published'] }} published on that run @endif
        </p>
        @unless ($health['ok'])
            <p>See the publishing scheduler log for the error.</p>
        @endunless
    @else
        <p>No scheduler run has been recorded yet.</p>
    @endif
    <p><a href="{{ route('xkar.workflow.queue', ['tab' => 'scheduled']) }}">{{ $overdue }} overdue</a></p>
</section>
<div class="card" style="overflow-x:auto">
    <table>
        <thead><tr><th scope="col">Time</th><th scope="col">Entry</th><th scope="col">Action</th><th scope="col">By</th><th scope="col">Details</th></tr></thead>
        <tbody>
        @forelse ($events as $event)
            <tr>
                <td>{{ $event->created_at }}</td>
                <td>{{ $event->title }} · {{ \App\Support\XkarAccess::SECTIONS[$event->kind] }}</td>
                <td>{{ \App\Support\XkarEditorialActivity::ACTIONS[$event->action] }}</td>
                <td>{{ $event->actor }}</td>
                <td style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $event->note }}</td>
            </tr>
        @empty
            <tr><td colspan="5">No publishing activity recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@include('xkar-cms.workflow-pagination', ['items' => $events])
@endsection
