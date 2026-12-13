@extends('xkar-cms.workspace')
@section('title', 'Inventory')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Catalog', 'storeTab' => 'inventory'])
@include('xkar-cms.workflow-feedback')
@if ($products->isEmpty())
    <p>Add a <a href="{{ route('xkar.store.products') }}">product</a> before creating a purchasable variant.</p>
@else
    <h3>{{ $variant ? 'Edit variant' : 'Add variant' }}</h3>
    <form class="contact-form" method="post" action="{{ route('xkar.store.inventory.save', ['id' => $variant->id ?? null]) }}">
        @csrf
        @if ($variant)
            <input type="hidden" name="original_stock" value="{{ $variant->stock }}">
            <input type="hidden" name="product_id" value="{{ $variant->product_id }}">
        @else
            <label for="variant-product">Product</label>
            <select id="variant-product" name="product_id" required>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected((int) old('product_id') === (int) $product->id)>{{ $product->title }}</option>
                @endforeach
            </select>
        @endif
        @foreach (['name' => 'Variant name', 'sku' => 'SKU', 'price' => 'Price (IDR)', 'stock' => 'Available stock'] as $field => $label)
            <label for="variant-{{ $field }}">{{ $label }}</label>
            <input id="variant-{{ $field }}" name="{{ $field }}" value="{{ old($field, $variant->$field ?? '') }}" required
                @if ($field === 'price') type="number" min="1" max="999999999999"
                @elseif ($field === 'stock') type="number" min="0" max="1000000"
                @else maxlength="{{ $field === 'sku' ? 80 : 120 }}" @endif>
        @endforeach
        <label for="variant-active">Availability</label>
        <select id="variant-active" name="active">
            <option value="0" @selected(!(bool) old('active', $variant->active ?? false))>Inactive</option>
            <option value="1" @selected((bool) old('active', $variant->active ?? false))>Active</option>
        </select>
        <button type="submit">Save variant</button>
        @if ($variant)<a href="{{ route('xkar.store.inventory') }}">Cancel editing</a>@endif
    </form>
@endif
<h3>Variants</h3>
<ul>
    @forelse ($variants as $item)
        <li><a href="{{ route('xkar.store.inventory', ['edit' => $item->id]) }}">{{ $item->title }} · {{ $item->name }}</a>
            · {{ $item->sku }} · {{ $item->stock }} available · {{ $item->active ? 'Active' : 'Inactive' }}</li>
    @empty
        <li>No variants yet.</li>
    @endforelse
</ul>
@include('xkar-cms.workflow-pagination', ['items' => $variants])
@endsection
