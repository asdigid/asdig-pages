@extends('xkar-cms.workspace')
@section('title', 'Order Details')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Sales', 'storeTab' => 'orders', 'storePanelTitle' => 'Order #'.$order->id])
<p><a href="{{ route('xkar.store.orders') }}">All orders</a></p>
@include('xkar-cms.workflow-feedback')
<p>{{ \App\Http\Controllers\XkarStoreOrdersController::STATUSES[$order->status] }} · {{ ucfirst($order->delivery) }}</p>
<p>Reference {{ $order->reference }}</p>
<p>{{ $order->name }} · <a href="mailto:{{ $order->email }}">{{ $order->email }}</a></p>
@if ($order->address)
    <p style="white-space: pre-wrap">{{ $order->address }}</p>
@endif
@include('xkar-cms.store.order-items')
@include('xkar-cms.store.delivery-details')
@if ($transitions)
    <form class="contact-form" method="post" action="{{ route('xkar.store.order.update', $order->id) }}">
        @csrf
        @method('PATCH')
        <label for="order-status">Order action</label>
        <select id="order-status" name="status" required>
            <option value="">Choose action</option>
            @foreach ($transitions as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        @if (isset($transitions['shipped']))
            <label for="tracking-carrier">Carrier (optional)</label>
            <input id="tracking-carrier" name="tracking_carrier" maxlength="120" value="{{ old('tracking_carrier') }}">
            <label for="tracking-number">Tracking number (optional)</label>
            <input id="tracking-number" name="tracking_number" maxlength="120" value="{{ old('tracking_number') }}">
        @endif
        <button type="submit">Apply</button>
    </form>
@endif
@endsection
