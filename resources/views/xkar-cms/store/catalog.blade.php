@extends('xkar-layout')
@section('title', 'Product Catalog')
@section('content')
<section><div class="wrap">
    <h1>Product Catalog</h1>
    <p><a href="{{ route('xkar.store.cart') }}">View cart</a></p>
    @include('xkar-cms.workflow-feedback')
    <form class="contact-form" method="get" action="{{ route('xkar.store.public.catalog') }}">
        <label for="product-search">Search products</label>
        <input id="product-search" name="q" type="search" value="{{ request('q') }}" maxlength="120">
        <label for="product-category">Category</label>
        <select id="product-category" name="category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) request('category') === (int) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button type="submit">Search</button>
    </form>
    @forelse ($products as $product)
        @php
            $photo = $photos->get(json_decode($product->photos ?? '[]', true)[0] ?? 0);
        @endphp
        <article class="card">
            @if ($photo)
                <img src="{{ route('xkar.publishing.image', $photo->path) }}" alt="{{ $photo->alt ?? '' }}" loading="lazy" style="width:100%;max-width:16rem;height:auto">
            @endif
            <h2><a href="{{ route('xkar.store.public.product', $product->slug) }}">{{ $product->title }}</a></h2>
            @include('xkar-cms.store.price')
        </article>
    @empty
        <p>No products match your search.</p>
    @endforelse
    @include('xkar-cms.workflow-pagination', ['items' => $products])
</div></section>
@endsection
