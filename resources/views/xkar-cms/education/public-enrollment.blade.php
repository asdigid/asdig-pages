@extends('xkar-layout')
@section('title', 'Course Enrollment')
@section('content')
<section><div class="wrap">
    <h1>Course Enrollment</h1>
    @include('xkar-cms.workflow-feedback')
    <p><a href="{{ route('xkar.education.public.catalog', 'programs') }}">Browse programs</a></p>
    @forelse ($batches as $batch)
        <article class="card">
            <h2>{{ $batch->program_title }} · {{ $batch->title }}</h2>
            <p>{{ \Illuminate\Support\Carbon::parse($batch->starts_at)->format('d M Y, H:i') }}
                – {{ \Illuminate\Support\Carbon::parse($batch->ends_at)->format('d M Y, H:i T') }}</p>
            <form class="contact-form" method="post" action="{{ route('xkar.education.enroll', $batch->id) }}">
                @csrf
                <label for="enrollment-name-{{ $batch->id }}">Your name</label>
                <input id="enrollment-name-{{ $batch->id }}" name="name" autocomplete="name" maxlength="120" required>
                <label for="enrollment-email-{{ $batch->id }}">Your email</label>
                <input id="enrollment-email-{{ $batch->id }}" name="email" type="email" autocomplete="email" maxlength="254" required>
                <button type="submit">Enroll in this batch</button>
            </form>
        </article>
    @empty
        <p>No course batches are open for enrollment.</p>
    @endforelse
    @include('xkar-cms.workflow-pagination', ['items' => $batches])
</div></section>
@endsection
