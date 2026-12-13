@extends('xkar-cms.workspace')
@section('title', \App\Support\XkarEducation::SECTIONS[$section])
@section('content')
<h1>{{ \App\Support\XkarEducation::SECTIONS[$section] }}</h1>
@include('xkar-cms.workflow-feedback')
<p><a href="{{ route('xkar.education.public.catalog', $section) }}">View public listing</a></p>
<section class="card">
    <h2>{{ $entry ? 'Edit entry' : 'Add entry' }}</h2>
    <form class="contact-form" method="post" action="{{ route('xkar.education.catalog.save', [$section, $entry->id ?? null]) }}">
        @csrf
        <label for="education-title">{{ $section === 'directory' ? 'Name' : 'Title' }}</label>
        <input id="education-title" name="title" maxlength="160" value="{{ old('title', $entry->title ?? '') }}" required>
        @include('xkar-cms.education.catalog-fields')
        <label for="education-description">{{ $section === 'directory' ? 'Biography' : 'Description' }}</label>
        <textarea id="education-description" name="description" rows="5" maxlength="10000" required>{{ old('description', $entry->description ?? '') }}</textarea>
        <label for="education-published">Visibility</label>
        <select id="education-published" name="published">
            <option value="0" @selected(!(bool) old('published', $entry->published ?? false))>Draft</option>
            <option value="1" @selected((bool) old('published', $entry->published ?? false))>Published</option>
        </select>
        <button type="submit">Save entry</button>
        @if ($entry)<a href="{{ route('xkar.education.catalog', $section) }}">Cancel editing</a>@endif
    </form>
</section>
<h2>Entries</h2>
<ul>
    @forelse ($entries as $item)
        <li><a href="{{ route('xkar.education.catalog', ['section' => $section, 'edit' => $item->id]) }}">{{ $item->title }}</a>
            · {{ $item->published ? 'Published' : 'Draft' }}</li>
    @empty
        <li>No entries yet.</li>
    @endforelse
</ul>
@include('xkar-cms.workflow-pagination', ['items' => $entries])
@endsection
