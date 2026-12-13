@extends('xkar-cms.workspace')
@section('title', 'Story Categories')
@section('content')
<h1>Stories</h1>
@include('xkar-cms.page-description', ['description' => 'Write and publish stories, news, and announcements.'])
@include('xkar-cms.content-tabs', ['contentSection' => 'stories'])
<h2>Story Categories</h2>
@include('xkar-cms.page-description', ['description' => 'Create and edit the categories used to organize stories.'])
@if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
@if ($errors->any())
    <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
<form class="contact-form" action="{{ route('xkar.admin.story-categories.save') }}" method="post">
    @csrf
    <label for="new-category">New category</label>
    <input id="new-category" name="name" required maxlength="100">
    <button class="button">Add category</button>
</form>
<h3>Existing categories</h3>
@forelse ($categories as $category)
    <form class="contact-form" action="{{ route('xkar.admin.story-categories.save', ['id' => $category->id]) }}" method="post">
        @csrf
        <label for="category-{{ $category->id }}">Category name</label>
        <input id="category-{{ $category->id }}" name="name" value="{{ $category->name }}" required maxlength="100">
        <button class="button">Save name</button>
    </form>
@empty
    <p>No categories yet.</p>
@endforelse
@if ($categories->previousPageUrl()) <a href="{{ $categories->previousPageUrl() }}">Previous</a> @endif
@if ($categories->nextPageUrl()) <a href="{{ $categories->nextPageUrl() }}">Next</a> @endif
@endsection
