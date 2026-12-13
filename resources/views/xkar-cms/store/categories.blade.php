@extends('xkar-cms.workspace')
@section('title', 'Product Categories')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Catalog', 'storeTab' => 'categories'])
@include('xkar-cms.workflow-feedback')
<form class="contact-form" method="post" action="{{ route('xkar.store.categories.save') }}">
    @csrf
    <label for="new-category">New category</label>
    <input id="new-category" name="name" maxlength="120" required>
    <button type="submit">Add category</button>
</form>
<h3>Existing categories</h3>
@forelse ($categories as $category)
    <form class="contact-form" method="post" action="{{ route('xkar.store.categories.save', $category->id) }}">
        @csrf
        <label for="category-{{ $category->id }}">Category name</label>
        <input id="category-{{ $category->id }}" name="name" value="{{ $category->name }}" maxlength="120" required>
        <button type="submit">Save name</button>
    </form>
@empty
    <p>No categories yet.</p>
@endforelse
@include('xkar-cms.workflow-pagination', ['items' => $categories])
@endsection
