@extends('xkar-cms.workspace')
@section('title', 'Store Statistics')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Reports', 'storeTab' => 'statistics'])
<dl class="card">
    <dt>Published products</dt><dd>{{ $products[1] ?? 0 }}</dd>
    <dt>Draft products</dt><dd>{{ $products[0] ?? 0 }}</dd>
    <dt>Units available for sale</dt><dd>{{ $available }}</dd>
    <dt>Active variants out of stock</dt><dd>{{ $outOfStock }}</dd>
    <dt>Orders awaiting payment</dt><dd>{{ $pending }}</dd>
    <dt>New quote requests</dt><dd>{{ $newQuotes }}</dd>
    <dt>Unique buyer email addresses</dt><dd>{{ $buyerCount }}</dd>
</dl>
@endsection
