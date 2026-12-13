@extends('xkar-cms.workspace')
@section('title', 'Store Customers')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Customers', 'storeTab' => 'customers'])
<p>Guest buyers grouped by the email address they used at checkout.</p>
@include('xkar-cms.workflow-feedback')
<form class="contact-form" method="get" action="{{ route('xkar.store.customers') }}">
    <label for="store-customer-email">Search by email</label>
    <input id="store-customer-email" name="email" type="search" maxlength="254" value="{{ $email }}">
    <button type="submit">Search</button>
</form>
<div style="overflow-x:auto">
    <table class="cms-table">
        <thead><tr><th scope="col">Email</th><th scope="col">Orders</th><th scope="col">Last ordered</th></tr></thead>
        <tbody>
            @forelse ($customers as $customer)
                <tr><td>{{ $customer->email }}</td><td>{{ $customer->order_count }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($customer->last_order_at)->format('d M Y, H:i') }}</td></tr>
            @empty
                <tr><td colspan="3">No buyers match your search.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('xkar-cms.workflow-pagination', ['items' => $customers])
@endsection
