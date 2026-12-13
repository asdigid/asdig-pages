@extends('xkar-cms.workspace')
@section('title', 'Admissions Settings')
@section('content')
@include('xkar-cms.education.tabs')
<h2>Admissions Settings</h2>
@include('xkar-cms.page-description', ['description' => 'Choose the published page that will display the admissions inquiry form.'])
@include('xkar-cms.workflow-feedback')
@php
    $selectedPage = $pages->firstWhere('id', $pageId);
@endphp
@if ($pageId && !$selectedPage)
    <p role="status">The selected page is unavailable. Publish it again or choose another page.</p>
@endif
<form method="post" class="contact-form" action="{{ route('xkar.education.settings.update') }}">
    @csrf
    <label for="admissions-page">Published top-level page</label>
    <select id="admissions-page" name="page_id">
        <option value="0">Hide inquiry form</option>
        @foreach ($pages as $page)
            <option value="{{ $page->id }}" @selected((int) old('page_id', $pageId) === (int) $page->id)>{{ $page->title }}</option>
        @endforeach
    </select>
    <button type="submit">Save admissions settings</button>
</form>
@if ($selectedPage)
    <p><a href="{{ url('pages/'.$selectedPage->slug).'#admissions-inquiry' }}">View public inquiry form</a></p>
@endif
@endsection
