@extends('xkar-layout')
@section('title', $product->title)
@section('content')
<section><div class="wrap">
    <p><a href="{{ route('xkar.store.public.catalog') }}">Product catalog</a></p>
    <h1>{{ $product->title }}</h1>
    @include('xkar-cms.store.price')
    @foreach ($photos as $photo)
        <img src="{{ route('xkar.publishing.image', $photo->path) }}" alt="{{ $photo->alt ?? '' }}" loading="lazy" style="width:100%;max-width:24rem;height:auto">
    @endforeach
    <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $product->description }}</p>
    @if ($product->specifications)
        <h2>Specifications</h2>
        <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $product->specifications }}</p>
    @endif
    @if ($variants->isNotEmpty())
        <h2>Purchase options</h2>
        <p><a href="{{ route('xkar.store.cart') }}">View cart</a></p>
        @foreach ($variants as $variant)
            <p>{{ $variant->name }} · Rp {{ number_format($variant->price, 0, ',', '.') }}</p>
            @if ($variant->stock > 0)
                <form class="contact-form" method="post" action="{{ route('xkar.store.cart.update', $variant->id) }}">
                    @csrf
                    <label for="variant-quantity-{{ $variant->id }}">Quantity for {{ $variant->name }}</label>
                    <input id="variant-quantity-{{ $variant->id }}" name="quantity" type="number" value="1" min="1" max="{{ min(100, $variant->stock) }}" required>
                    <button type="submit">Add to cart</button>
                </form>
            @else
                <p>Out of stock</p>
            @endif
        @endforeach
    @endif
    <h2>Request a quote</h2>
    @include('xkar-cms.workflow-feedback')
    <form class="contact-form" method="post" action="{{ route('xkar.store.public.quote', $product->slug) }}">
        @csrf
        <label for="quote-name">Your name</label>
        <input id="quote-name" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required>
        <label for="quote-email">Your email</label>
        <input id="quote-email" name="email" type="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" required>
        <label for="quote-quantity">Quantity</label>
        <input id="quote-quantity" name="quantity" type="number" min="1" max="1000000" value="{{ old('quantity', 1) }}" required>
        <label for="quote-message">Additional details</label>
        <textarea id="quote-message" name="message" maxlength="2000" rows="4">{{ old('message') }}</textarea>
        <div hidden><input name="website" tabindex="-1" autocomplete="off"></div>
        <button type="submit">Send quote request</button>
    </form>
</div></section>
@endsection
