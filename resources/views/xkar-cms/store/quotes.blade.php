@extends('xkar-cms.workspace')
@section('title', 'Quote Requests')
@section('content')
@include('xkar-cms.store.section-heading', ['storeSection' => 'Sales', 'storeTab' => 'quotes'])
@include('xkar-cms.workflow-feedback')
<nav class="xkar-menu-tabs" aria-label="Quote status">
    <a href="{{ route('xkar.store.quotes') }}" @if (!$status) aria-current="page" @endif>All requests</a>
    @foreach (\App\Http\Controllers\XkarStoreController::QUOTE_STATUSES as $key => $label)
        <a href="{{ route('xkar.store.quotes', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@forelse ($quotes as $quote)
    <article class="card">
        <h3>{{ $quote->product_title }} · {{ $quote->quantity }} units</h3>
        <p>{{ $quote->name }} · <a href="mailto:{{ $quote->email }}">{{ $quote->email }}</a></p>
        <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $quote->message }}</p>
        <form method="post" class="contact-form" action="{{ route('xkar.store.quotes.update', $quote->id) }}">
            @csrf
            @method('PATCH')
            <label for="quote-status-{{ $quote->id }}">Follow-up status</label>
            <select id="quote-status-{{ $quote->id }}" name="status">
                @foreach (\App\Http\Controllers\XkarStoreController::QUOTE_STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($quote->status === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit">Save status</button>
        </form>
    </article>
@empty
    <p>No quote requests match this view.</p>
@endforelse
@include('xkar-cms.workflow-pagination', ['items' => $quotes])
@endsection
