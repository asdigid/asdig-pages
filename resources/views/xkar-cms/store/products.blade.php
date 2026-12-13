@extends('xkar-cms.workspace')
@section('title', 'Products')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Catalog', 'storeTab' => 'products'])
<p><a href="{{ route('xkar.store.public.catalog') }}">View public catalog</a></p>
@include('xkar-cms.workflow-feedback')
<h3>{{ $product ? 'Edit product' : 'Add product' }}</h3>
<form class="contact-form" method="post" action="{{ route('xkar.store.products.save', ['id' => $product->id ?? null]) }}">
    @csrf
    <label for="store-title">Product name</label>
    <input id="store-title" name="title" value="{{ old('title', $product->title ?? '') }}" maxlength="160" required>
    <label for="store-slug">URL slug</label>
    <input id="store-slug" name="slug" value="{{ old('slug', $product->slug ?? '') }}" maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="example-product" required>
    <label for="store-category">Category</label>
    <select id="store-category" name="category_id">
        <option value="">Uncategorized</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id ?? 0) === (int) $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <label for="store-description">Description</label>
    <textarea id="store-description" name="description" maxlength="10000" rows="5" required>{{ old('description', $product->description ?? '') }}</textarea>
    <label for="store-specs">Specifications</label>
    <textarea id="store-specs" name="specifications" maxlength="10000" rows="4">{{ old('specifications', $product->specifications ?? '') }}</textarea>
    <label for="store-price">Price (IDR, optional)</label>
    <input id="store-price" name="price_idr" type="number" min="0" max="999999999999" value="{{ old('price_idr', $product->price_idr ?? '') }}">
    <label for="store-photos">Product photos (up to eight)</label>
    <select id="store-photos" name="photos[]" multiple aria-describedby="store-photos-help">
        @foreach ($photos as $photo)
            <option value="{{ $photo->id }}" @selected(in_array((int) $photo->id, array_map('intval', (array) old('photos', $selectedPhotos)), true))>{{ $photo->name }}</option>
        @endforeach
    </select>
    <p id="store-photos-help">Upload images in the <a href="{{ route('xkar.publishing.media') }}">Media Library</a> before selecting them here.</p>
    <label for="store-visibility">Visibility</label>
    <select id="store-visibility" name="published">
        <option value="0" @selected(!(bool) old('published', $product->published ?? false))>Draft</option>
        <option value="1" @selected((bool) old('published', $product->published ?? false))>Published</option>
    </select>
    <button type="submit">Save product</button>
    @if ($product)<a href="{{ route('xkar.store.products') }}">Cancel edit</a>@endif
</form>
<h3>Catalog entries</h3>
<ul>
    @forelse ($products as $item)
        <li><a href="{{ route('xkar.store.products', ['edit' => $item->id]) }}">{{ $item->title }}</a> · {{ $item->published ? 'Published' : 'Draft' }}</li>
    @empty
        <li>No products yet.</li>
    @endforelse
</ul>
@include('xkar-cms.workflow-pagination', ['items' => $products])
@endsection
