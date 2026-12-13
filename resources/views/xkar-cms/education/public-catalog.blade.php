@extends('xkar-layout')
@section('title', \App\Support\XkarEducation::SECTIONS[$section])
@section('content')
<section><div class="wrap">
    <h1>{{ \App\Support\XkarEducation::SECTIONS[$section] }}</h1>
    @include('xkar-cms.workflow-feedback')
    @if ($section === 'programs')
        <p><a href="{{ route('xkar.education.public.enrollment') }}">Course enrollment</a></p>
    @endif
    <form class="contact-form" method="get" action="{{ route('xkar.education.public.catalog', $section) }}">
        <label for="education-search">Search</label>
        <input id="education-search" name="q" maxlength="120" value="{{ request('q') }}">
        @if ($section === 'programs')
            <label for="education-program-type">Program type</label>
            <select id="education-program-type" name="type">
                <option value="">All program types</option>
                @foreach (\App\Support\XkarEducation::PROGRAM_TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit">Search</button>
    </form>
    @forelse ($entries as $item)
        <article class="card">
            <h2>{{ $item->title }}</h2>
            @if ($item->category)<p>{{ \App\Support\XkarEducation::PROGRAM_TYPES[$item->category] }}</p>@endif
            @if ($item->group_name)<p>{{ $item->group_name }}</p>@endif
            @if ($item->starts_at)
                <p>{{ \Illuminate\Support\Carbon::parse($item->starts_at)->format('d M Y, H:i') }}
                    – {{ \Illuminate\Support\Carbon::parse($item->ends_at)->format('d M Y, H:i T') }}</p>
            @endif
            @if ($item->location)<p>{{ $item->location }}</p>@endif
            <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $item->description }}</p>
        </article>
    @empty
        <p>No published entries match your search.</p>
    @endforelse
    @include('xkar-cms.workflow-pagination', ['items' => $entries])
</div></section>
@endsection
