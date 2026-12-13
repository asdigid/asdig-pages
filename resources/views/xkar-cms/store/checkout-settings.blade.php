@extends('xkar-cms.workspace')
@section('title', 'Store Settings')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Store Settings', 'storeTab' => 'checkout-settings'])
@include('xkar-cms.workflow-feedback')
<form class="contact-form" method="post" action="{{ route('xkar.store.checkout-settings.save') }}">
    @csrf
    <label for="store-payment">Manual payment instructions</label>
    <textarea id="store-payment" name="store_payment" rows="5" maxlength="2000">{{ old('store_payment', $settings['store_payment'] ?? '') }}</textarea>
    <p>Customers see these instructions after placing an order. Leave this blank to disable checkout.</p>
    <label for="store-pickup">Allow pickup</label>
    <select id="store-pickup" name="store_pickup">
        <option value="0" @selected(!(bool) old('store_pickup', $settings['store_pickup'] ?? false))>No</option>
        <option value="1" @selected((bool) old('store_pickup', $settings['store_pickup'] ?? false))>Yes</option>
    </select>
    <label for="store-pickup-instructions">Pickup instructions</label>
    <textarea id="store-pickup-instructions" name="store_pickup_instructions" rows="4" maxlength="2000">{{ old('store_pickup_instructions', $settings['store_pickup_instructions'] ?? '') }}</textarea>
    <label for="store-shipping">Standard shipping fee (IDR)</label>
    <input id="store-shipping" name="store_shipping" type="number" min="0" max="999999999999" value="{{ old('store_shipping', $settings['store_shipping'] ?? '') }}">
    <p>Leave blank to hide standard shipping. <a href="{{ route('xkar.store.shipping') }}">Manage other shipping methods</a>.</p>
    <button type="submit">Save checkout settings</button>
</form>
@endsection
