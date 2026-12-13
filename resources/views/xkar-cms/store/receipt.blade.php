@extends('xkar-layout')
@section('title', 'Order Receipt')
@section('content')
<section><div class="wrap">
    <h1>Order Receipt</h1>
    <p>Reference {{ $order->reference }}</p>
    <p>{{ \App\Http\Controllers\XkarStoreOrdersController::STATUSES[$order->status] }} · {{ ucfirst($order->delivery) }}</p>
    @include('xkar-cms.store.order-items')
    @include('xkar-cms.store.delivery-details')
    @if ($order->status === 'pending')
        <h2>Payment instructions</h2>
        <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $order->payment_instructions }}</p>
    @endif
    <p>Save this page address to check your order status.</p>
    <a href="{{ route('xkar.store.public.catalog') }}">Return to catalog</a>
</div></section>
@endsection
