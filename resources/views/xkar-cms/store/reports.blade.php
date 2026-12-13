@extends('xkar-cms.workspace')
@section('title', 'Store Reports')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Reports', 'storeTab' => 'reports'])
@include('xkar-cms.workflow-feedback')
<p>Order counts use the date the order was placed. Sales totals use the date payment was confirmed.</p>
<form class="contact-form" method="get" action="{{ route('xkar.store.reports') }}">
    <label for="report-from">From</label>
    <input type="date" id="report-from" name="from" value="{{ $from->toDateString() }}" required>
    <label for="report-to">Through</label>
    <input type="date" id="report-to" name="to" value="{{ $to->toDateString() }}" required>
    <button type="submit">Apply dates</button>
</form>
<h3>Orders placed</h3>
<ul>
    @foreach (\App\Http\Controllers\XkarStoreOrdersController::STATUSES as $key => $label)
        <li>{{ $label }} · {{ $totalsByStatus[$key] ?? 0 }}</li>
    @endforeach
</ul>
<h3>Confirmed payments</h3>
<dl>
    <dt>Paid orders</dt><dd>{{ $sales->order_count }}</dd>
    <dt>Product sales</dt><dd>Rp {{ number_format($sales->total - $sales->shipping, 0, ',', '.') }}</dd>
    <dt>Shipping collected</dt><dd>Rp {{ number_format($sales->shipping, 0, ',', '.') }}</dd>
    <dt>Total collected</dt><dd>Rp {{ number_format($sales->total, 0, ',', '.') }}</dd>
</dl>
<h3>Paid items by SKU</h3>
<div style="overflow-x:auto">
    <table class="cms-table">
        <thead><tr><th scope="col">SKU</th><th scope="col">Item</th><th scope="col">Units</th><th scope="col">Sales</th></tr></thead>
        <tbody>
            @forelse ($items as $item)
                <tr><td>{{ $item->sku }}</td><td>{{ $item->description }}</td><td>{{ $item->units }}</td>
                    <td>Rp {{ number_format($item->sales, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="4">No paid items in this date range.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('xkar-cms.workflow-pagination')
@endsection
