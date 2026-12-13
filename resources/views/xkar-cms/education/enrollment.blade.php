@extends('xkar-cms.workspace')
@section('title', 'Enrollment')
@section('content')
<h1>Enrollment</h1>
@include('xkar-cms.page-description', ['description' => 'Manage course batches, seat limits, and registrations.'])
@include('xkar-cms.workflow-feedback')
<p><a href="{{ route('xkar.education.public.enrollment') }}">View public enrollment</a></p>
<h2>Course batches</h2>
<ul>
    @forelse ($batches as $batch)
        <li><a href="{{ route('xkar.education.enrollment', $batch->id) }}">{{ $batch->title }}</a></li>
    @empty
        <li>No course batches yet.</li>
    @endforelse
</ul>
@include('xkar-cms.workflow-pagination', ['items' => $batches])
@if ($selected)
    <p><a href="{{ route('xkar.education.enrollment') }}">Add another batch</a></p>
@endif
<h2>{{ $selected ? 'Edit batch' : 'Add batch' }}</h2>
@if ($courses->isEmpty())
    <p>Create a training course in <a href="{{ route('xkar.education.catalog', 'programs') }}">Programs</a> before adding a batch.</p>
@else
    <form class="contact-form card" method="post" action="{{ route('xkar.education.batch.save', ['batch' => $selected->id ?? null]) }}">
        @csrf
        <label for="education-course">Training course</label>
        <select id="education-course" name="program_id" required>
            @foreach ($courses as $course)
                <option value="{{ $course->id }}" @selected((int) old('program_id', $selected->program_id ?? 0) === (int) $course->id)>{{ $course->title }}</option>
            @endforeach
        </select>
        <label for="education-batch-title">Batch name</label>
        <input id="education-batch-title" name="title" maxlength="160" value="{{ old('title', $selected->title ?? '') }}" required>
        @include('xkar-cms.education.dates', ['record' => $selected])
        <label for="education-capacity">Seats</label>
        <input id="education-capacity" name="capacity" type="number" min="1" max="10000" value="{{ old('capacity', $selected->capacity ?? '') }}" required>
        <label for="education-open">Registration</label>
        <select id="education-open" name="open">
            <option value="0" @selected(!(bool) old('open', $selected->open ?? false))>Closed</option>
            <option value="1" @selected((bool) old('open', $selected->open ?? false))>Open</option>
        </select>
        <button type="submit">Save batch</button>
    </form>
@endif
@if ($selected)
    <h2>Registrations</h2>
    @forelse ($enrollments as $registration)
        <article class="card">
            <p>{{ $registration->name }} · {{ $registration->email }} · {{ $registration->cancelled_at ? 'Cancelled' : 'Enrolled' }}</p>
            @unless ($registration->cancelled_at)
                <form method="post" action="{{ route('xkar.education.enrollment.cancel', [$selected->id, $registration->id]) }}">
                    @csrf
                    <button type="submit">Cancel enrollment</button>
                </form>
            @endunless
        </article>
    @empty
        <p>No registrations yet.</p>
    @endforelse
    @include('xkar-cms.workflow-pagination', ['items' => $enrollments])
@endif
@endsection
