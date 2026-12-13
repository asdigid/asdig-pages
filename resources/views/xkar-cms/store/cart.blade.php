@extends('xkar-layout')
@section('title', 'Shopping Cart')
@section('content')
<section><div class="wrap">
    <h1>Shopping Cart</h1>
    <p><a href="{{ route('xkar.store.public.catalog') }}">Continue shopping</a></p>
    @include('xkar-cms.workflow-feedback')
    @php
        $subtotal = 0;
        $available = true;
        $shipping = (bool) array_diff_key($deliveryOptions, ['pickup' => true]);
    @endphp
    @forelse ($cart as $id => $quantity)
        @php
            $variant = $variants->get($id);
            $available = $available && $variant && $variant->stock >= $quantity;
            $subtotal += ($variant->price ?? 0) * $quantity;
        @endphp
        <article class="card">
            @if ($variant)
                <h2>{{ $variant->title }} · {{ $variant->name }}</h2>
                <p>Rp {{ number_format($variant->price, 0, ',', '.') }} each · {{ $variant->stock }} available</p>
            @else
                <h2>Unavailable item</h2>
            @endif
            <form method="post" class="contact-form" action="{{ route('xkar.store.cart.update', $id) }}">
                @csrf
                @if ($variant && $variant->stock > 0)
                    <label for="cart-quantity-{{ $id }}">Quantity</label>
                    <input id="cart-quantity-{{ $id }}" name="quantity" type="number" min="1" max="{{ min(100, $variant->stock) }}" value="{{ min($quantity, $variant->stock) }}">
                    <button type="submit">Update quantity</button>
                @endif
                <button type="submit" name="quantity" value="0" formnovalidate>Remove</button>
            </form>
        </article>
    @empty
        <p>Your cart is empty.</p>
    @endforelse
    @if ($cart)
        <p><strong>Subtotal</strong> Rp {{ number_format($subtotal, 0, ',', '.') }}</p>
        @if (!$available)
            <p>Update or remove unavailable items to proceed.</p>
        @elseif (filled($settings['store_payment'] ?? null) && $deliveryOptions)
            <h2>Guest checkout</h2>
            <form class="contact-form" method="post" action="{{ route('xkar.store.checkout') }}">
                @csrf
                <input type="hidden" name="key" value="{{ $checkoutKey }}">
                <label for="checkout-name">Name</label>
                <input id="checkout-name" name="name" autocomplete="name" maxlength="120" value="{{ old('name') }}" required>
                <label for="checkout-email">Email</label>
                <input id="checkout-email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required>
                <label for="checkout-delivery">Delivery</label>
                <select id="checkout-delivery" name="delivery" required>
                    @foreach ($deliveryOptions as $key => $option)
                        <option value="{{ $key }}" @selected(old('delivery') === $key)>{{ $option['name'] }}{{ $option['estimate'] ? ' · '.$option['estimate'] : '' }}
                            · Rp {{ number_format($subtotal + $option['fee'], 0, ',', '.') }} total</option>
                    @endforeach
                </select>
                @if ($shipping)
                    <label for="checkout-address">Shipping address (required for shipping)</label>
                    <textarea id="checkout-address" name="address" autocomplete="street-address" maxlength="1000">{{ old('address') }}</textarea>
                @endif
                <button type="submit">Place order with manual payment</button>
            </form>
        @else
            <p>Checkout is currently unavailable.</p>
        @endif
    @endif
</div></section>
@endsection
