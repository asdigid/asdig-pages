@extends('xkar-cms.workspace')
@section('title', 'Shipping')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Shipping', 'storeTab' => 'shipping'])
@include('xkar-cms.workflow-feedback')
<p>Set a fixed fee for each shipping method. Active methods appear at checkout.</p>
<h2>{{ $method ? 'Edit shipping method' : 'Add shipping method' }}</h2>
<form method="post" class="contact-form" action="{{ route('xkar.store.shipping.save', ['id' => $method->id ?? null]) }}">
    @csrf
    <label for="shipping-name">Method name</label>
    <input id="shipping-name" name="name" maxlength="120" value="{{ old('name', $method->name ?? '') }}" required>
    <label for="shipping-estimate">Delivery estimate (optional)</label>
    <input id="shipping-estimate" name="estimate" maxlength="120" value="{{ old('estimate', $method->estimate ?? '') }}" placeholder="2–4 business days">
    <label for="shipping-fee">Fee (IDR)</label>
    <input id="shipping-fee" name="fee" type="number" min="0" max="999999999999" value="{{ old('fee', $method->fee ?? '') }}" required>
    <label for="shipping-active">Availability</label>
    <select id="shipping-active" name="active">
        <option value="0" @selected(!(bool) old('active', $method->active ?? false))>Inactive</option>
        <option value="1" @selected((bool) old('active', $method->active ?? false))>Active</option>
    </select>
    <button type="submit">Save method</button>
    @if ($method)<a href="{{ route('xkar.store.shipping') }}">Cancel edit</a>@endif
</form>
<h2>Shipping methods</h2>
<ul>
    @forelse ($methods as $item)
        <li><a href="{{ route('xkar.store.shipping', ['edit' => $item->id]) }}">{{ $item->name }}</a>
            · Rp {{ number_format($item->fee, 0, ',', '.') }} · {{ $item->active ? 'Active' : 'Inactive' }}</li>
    @empty
        <li>No additional shipping methods yet.</li>
    @endforelse
</ul>
@include('xkar-cms.workflow-pagination', ['items' => $methods])
@endsection
