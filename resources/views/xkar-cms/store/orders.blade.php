@extends('xkar-cms.workspace')
@section('title', 'Orders')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Sales', 'storeTab' => 'orders'])
<nav class="xkar-menu-tabs" aria-label="Order status">
    <a href="{{ route('xkar.store.orders') }}" @if (!$status) aria-current="page" @endif>All</a>
    @foreach (\App\Http\Controllers\XkarStoreOrdersController::STATUSES as $key => $label)
        <a href="{{ route('xkar.store.orders', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<ul>
    @forelse ($orders as $order)
        <li><a href="{{ route('xkar.store.order', $order->id) }}">Order #{{ $order->id }} · {{ $order->name }}</a>
            · {{ \App\Http\Controllers\XkarStoreOrdersController::STATUSES[$order->status] }}
            · Rp {{ number_format($order->total, 0, ',', '.') }}</li>
    @empty
        <li>No orders match this view.</li>
    @endforelse
</ul>
@include('xkar-cms.workflow-pagination', ['items' => $orders])
@endsection
